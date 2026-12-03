<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title'             => 'required|string|max:1000',
            'code'              => 'nullable|string|max:255',
            'manager'           => 'required|string|max:255',
            'program'           => 'required|string|max:255',
            'budget'            => 'nullable|numeric|min:0',
            'currency'          => ['required', Rule::in(array_keys(Project::CURRENCIES))],
            'stage'             => ['required', Rule::in(Project::STAGES)],
            'role'              => ['nullable', Rule::in(Project::ROLES)],
            'partners'          => 'nullable|string',
            'start_date'        => 'nullable|date',
            'end_date'          => 'nullable|date|after_or_equal:start_date',
            'contract_date'     => 'nullable|date',
            'description'       => 'nullable|string',
            'strategic_goal_id' => 'nullable|exists:strategic_goals,id',
            'application_no'       => 'nullable|string|max:255',
            'application_date'     => 'nullable|date',
            'expected_result_date' => 'nullable|date',
            'info_request'         => 'nullable|string',
            'next_action'          => 'nullable|string',
            'responsible'          => 'nullable|string|max:255',
            'unit'                 => 'nullable|string|max:255',
                        'report_frequency'     => 'nullable|string|max:50',
            'next_report_date'     => 'nullable|date',
            'interim_report_date'  => 'nullable|date',
            'final_report_date'    => 'nullable|date',
            'report_note'          => 'nullable|string|max:1000',
        ];
    }
}