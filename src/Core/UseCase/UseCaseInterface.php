<?php
namespace App\Core\UseCase;

/**
 * A use case takes a typed input object (one class per use case, named after
 * it with an "Input" suffix) and returns a result: an entity, a scalar, void,
 * or a typed output object ("Output" suffix). Turning the result into the
 * HTTP response is the controller's job (serialize helper).
 *
 * @template-contravariant TInput of object
 * @template-covariant TResult = mixed
 */
interface UseCaseInterface
{
    /**
     * @param TInput $input
     * @return TResult
     */
    public function execute(object $input);
}
