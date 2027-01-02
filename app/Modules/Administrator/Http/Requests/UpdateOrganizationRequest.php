<?php

namespace App\Modules\Administrator\Http\Requests;

class UpdateOrganizationRequest extends StoreOrganizationRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $uuid = (string) $this->input('uuid', '');

        return array_merge(
            [
                'uuid' => ['required', 'uuid', 'exists:organizations,uuid'],
            ],
            $this->baseRules($uuid),
            $this->ownerRules()
        );
    }
}
