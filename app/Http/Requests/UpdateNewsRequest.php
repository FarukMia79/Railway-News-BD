<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNewsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $newsParam = $this->route('news') ?? $this->route('id');
        $newsId = is_object($newsParam) ? $newsParam->id : $newsParam;

        return [
            'title' => 'required|string|max:255',
            'slug' => [
                'required',
                'string',
                'max:255',
                Rule::unique('news', 'slug')->ignore($newsId),
            ],
            'category_id' => 'required|exists:categories,id',
            'sub_category_id' => 'nullable|exists:sub_categories,id',
            'division_id' => 'nullable|exists:divisions,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'content' => 'required|string',
            'status' => 'required|in:draft,published',
            'is_breaking' => 'boolean',
            'is_slider' => 'boolean',
            'allow_comment' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'খবরের শিরোনাম অবশ্যই লিখতে হবে।',
            'slug.unique' => 'এই শিরোনামে অন্য একটি নিউজ ইতিমধ্যে প্রকাশিত আছে (ডুপ্লিকেট নিউজ)। অনুগ্রহ করে শিরোনাম পরিবর্তন করুন।',
            'category_id.required' => 'একটি ক্যাটাগরি নির্বাচন করুন।',
            'content.required' => 'খবরের বিস্তারিত লেখা অবশ্যই দিতে হবে।',
            'image.image' => 'সঠিক ছবির ফাইল আপলোড করুন।',
            'image.max' => 'ছবির সাইজ সর্বোচ্চ ২ MB হতে পারবে।',
        ];
    }
}
