<?php

namespace App\Http\Requests\Post;

use Illuminate\Foundation\Http\FormRequest;

class StorePostCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email', 'max:255'],
            'content' => [
                'required',
                'string',
                'max:5000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (!is_string($value)) {
                        return;
                    }

                    $pattern = '~(?:\b[a-z][a-z0-9+.-]*:(?://)?\S+|www\.)|(?<![@\w-])(?:[a-z0-9-]+\.)+[a-z]{2,}(?:[/?#:][^\s]*)?|!\[[^\]]*\]\s*\([^)]+\)|\[[^\]]+\]\s*\([^)]+\)|<\s*/?\s*[a-z][^>]*>|data:image/[a-z0-9.+-]+;base64,~iu';

                    if (preg_match($pattern, $value) === 1) {
                        $fail('The :attribute cannot contain links or images.');
                    }
                },
            ],
        ];
    }
}
