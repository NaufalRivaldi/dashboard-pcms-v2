<?php

namespace App\Http\Requests\Master;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Creates or updates one master record: the record in the route when there is one, otherwise a new one.
 *
 * @template TModel of Model
 */
abstract class MasterDataRequest extends FormRequest
{
    /**
     * @return class-string<TModel>
     */
    abstract protected function modelClass(): string;

    public function authorize(): bool
    {
        $record = $this->record();

        return $record === null
            ? $this->user()->can('create', $this->modelClass())
            : $this->user()->can('update', $record);
    }

    /**
     * @return TModel|null
     */
    protected function record(): ?Model
    {
        $modelClass = $this->modelClass();

        foreach ($this->route()->parameters() as $parameter) {
            if ($parameter instanceof $modelClass) {
                return $parameter;
            }
        }

        return null;
    }
}
