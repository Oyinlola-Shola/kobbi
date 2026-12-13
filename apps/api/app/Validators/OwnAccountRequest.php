<?php

declare(strict_types=1);

namespace App\Validators;

use App\Constants\UserAccountFields;
use App\Constants\UserAccountValidation;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class OwnAccountRequest extends FormRequest
{
    public function rules(): array
    {
        return $this->protectedAccountFields();
    }

    public function authenticatedUser(): User
    {
        $user = $this->user();

        if (! $user instanceof User) {
            throw new AuthenticationException();
        }

        return $user;
    }

    protected function protectedAccountFields(): array
    {
        return array_fill_keys(UserAccountFields::PROTECTED, ['prohibited']);
    }

    protected function requireUpdateFields(Validator $validator, array $fields): void
    {
        if (array_intersect(array_keys($this->all()), $fields) === []) {
            $validator->errors()->add('fields', UserAccountValidation::UPDATE_FIELDS_REQUIRED);
        }
    }
}
