<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Exception;

/**
 * Thrown on HTTP 422 when the request payload fails server-side validation
 * before processing starts. Carries the per-field error messages.
 *
 * Note: a synchronous `generate` call can also return 422 with a generated
 * document that simply failed schematron validation. That case is NOT thrown
 * as an exception; it is returned as a {@see \VentNet\XInvoice\Response\GenerateResult}
 * with `isFailed() === true`.
 */
final class RequestValidationException extends ApiException
{
    /**
     * Field-level validation errors keyed by the (dot-notated) field name.
     *
     * @return array<string, array<int, string>>
     */
    public function getErrors(): array
    {
        $errors = $this->getBody()['errors'] ?? [];

        if (! is_array($errors)) {
            return [];
        }

        /** @var array<string, array<int, string>> $errors */
        return $errors;
    }
}
