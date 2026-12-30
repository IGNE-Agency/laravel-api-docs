<?php

declare(strict_types=1);

namespace Igne\ApiDocs\Errors;

use Dedoc\Scramble\Contracts\DocumentTransformer;
use Dedoc\Scramble\OpenApiContext;
use Dedoc\Scramble\Support\Generator\OpenApi;

/**
 * Closes the document once every operation is documented: adds the errors any request can get and
 * writes the schema of every error, of what they all have in common (`ApiError`), of the values
 * that tell them apart (`ApiErrorCode`) and of the rules an input can fail (`ValidationRuleCode`),
 * so a client can handle every error in one place.
 */
final readonly class ErrorSet implements DocumentTransformer
{
    public function __construct(
        private AppAnswers $answers,
        private ErrorSchemas $schemas,
        private SchemaFromSample $schemaFromSample,
    ) {}

    public function handle(OpenApi $document, OpenApiContext $context): void
    {
        $path = $this->schemas->anyPath;

        if ($path === null) {
            return;
        }

        foreach (ErrorSamples::ofAnyRequest() as $exception) {
            $answer = $this->answers->to($exception, 'GET', $path);

            if ($answer !== null) {
                $this->schemas->add($this->schemaFromSample->of($answer['body']), $exception::class, $answer['status']);
            }
        }

        foreach ($this->schemas->all() as $name => $schema) {
            $document->components->addSchema($name, RawSchema::asSchema($schema));
        }

        $this->schemas->reset();
    }
}
