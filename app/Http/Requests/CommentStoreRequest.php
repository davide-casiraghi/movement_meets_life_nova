<?php

namespace App\Http\Requests;

use App\Support\CommentCaptcha;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class CommentStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'email' => ['required','email'],
            'name' => ['required'],
            'body' => ['required'],
            'captcha_answer' => ['bail', 'required', function (string $attribute, mixed $value, Closure $fail) {
                if (! CommentCaptcha::check($this->input('captcha_id'), $value)) {
                    $fail(__('comment.captcha_wrong'));
                }
            }],
        ];
    }

    /** After an error, back to the form and not to the top of the article. */
    protected function getRedirectUrl()
    {
        return parent::getRedirectUrl().'#comment-form';
    }

    /**
     * Get the translated validation messages.
     *
     * @return array
     */
    public function messages()
    {
        return [
            'body.required' => __('comment.body_required'),
            'name.required' => __('comment.name_required'),
            'email.required' => __('comment.email_required'),
            'email.email' => __('comment.email_invalid'),
            'captcha_answer.required' => __('comment.captcha_required'),
        ];
    }
}
