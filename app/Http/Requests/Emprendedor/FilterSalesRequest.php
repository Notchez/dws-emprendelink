<?php

namespace App\Http\Requests\Emprendedor;

class FilterSalesRequest extends FilterEntrepreneurReportRequest
{
    protected $redirectRoute = 'entrepreneur.sales.index';

    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['estado']);

        return $rules;
    }
}
