<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Errors;

use Dedoc\Scramble\Contracts\OperationTransformer;
use Dedoc\Scramble\Support\Generator\Header;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\IntegerType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Generator\TypeTransformer;
use Dedoc\Scramble\Support\RouteInfo;
use Dedoc\Scramble\Support\Type\ObjectType;
use Igne\ApiDocs\Validation\RequestRules;
use Igne\ApiDocs\Validation\ValidationSamples;
use Igne\ApiDocs\Validation\ValidationSchema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Writes the error responses of an operation as the application really answers them: each exception
 * the operation can throw is built, rendered by the application's exception handler, and the answer
 * becomes the schema. Nothing describes an error format to this package.
 *
 * It is the only writer of error responses and runs after every other transformer.
 */
final readonly class RenderedErrors implements OperationTransformer
{
    public function __construct(
        private TypeTransformer $openApiTransformer,
        private AppAnswers $answers,
        private ErrorSchemas $schemas,
        private SchemaFromSample $schemaFromSample,
    ) {}

    public function handle(Operation $operation, RouteInfo $routeInfo): void
    {
        [$rules, $passwords] = RequestRules::take();

        $this->schemas->anyPath ??= $routeInfo->route->uri();

        // status => the content type, the headers and the names of the error schemas answered with it
        $answered = [];
        foreach ($routeInfo->getActionType()?->exceptions ?? [] as $type) {
            if (! $type instanceof ObjectType) {
                continue;
            }

            // A validation error is one schema for every request: each adds the rules it can fail to it.
            $isValidation = is_a($type->name, ValidationException::class, true);
            $samples = $isValidation ? ValidationSamples::of($rules, $passwords) : ErrorSamples::of($type, $this->openApiTransformer);

            $answers = array_values(array_filter(
                $this->answers->toEach($samples, $routeInfo->method, $routeInfo->route->uri()),
                static fn (array $answer): bool => $answer['status'] >= HttpResponse::HTTP_BAD_REQUEST,
            ));

            if ($answers === []) {
                continue;
            }

            // Several samples of one error (a validation error has at least two) merge into one schema.
            $status = $answers[0]['status'];
            $schemas = [];
            foreach ($answers as $answer) {
                $schema = $this->schemaFromSample->of($answer['body']);
                $schemas[] = $isValidation ? ValidationSchema::perInput($schema, $this->schemas->ruleCodes(...)) : $schema;

                $answered[$status]['contentType'] = $answer['contentType'];
                $answered[$status]['headers'] = [...($answered[$status]['headers'] ?? []), ...$answer['headers']];
            }

            $name = $this->schemas->add(SchemaFromSample::merge($schemas), $type->name, $status);

            $answered[$status]['names'][$name] = $name;
        }

        if ($answered === []) {
            return;
        }

        ksort($answered);

        // Scramble's own response for an answered status is replaced; any other response stays.
        $operation->responses = array_values(array_filter(
            $operation->responses ?? [],
            static fn (Response|Reference $response): bool => ! $response instanceof Response
                || ! isset($answered[(int) $response->code]),
        ));

        foreach ($answered as $status => $error) {
            $names = array_values($error['names']);
            $operation->addResponse($this->errorResponse($status, $error['contentType'], $error['headers'], $names));
        }
    }

    /**
     * @param  array<string, string>  $headers
     * @param  list<string>  $names
     */
    private function errorResponse(int $status, string $contentType, array $headers, array $names): Response
    {
        $response = Response::make($status)
            ->setDescription(ErrorSchemas::reasonPhrase($status) ?? 'Error')
            ->setContent($contentType, RawSchema::asSchema($this->schemas->response($names)));

        foreach ($headers as $header => $value) {
            $response->addHeader($header, new Header(
                description: $header === 'Retry-After' ? 'The number of seconds to wait before sending the request again.' : null,
                schema: Schema::fromType(is_numeric($value) ? new IntegerType : new StringType),
            ));
        }

        return $response;
    }
}
