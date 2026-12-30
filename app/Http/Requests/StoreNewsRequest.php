<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreNewsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // You can implement your authorization logic here
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => 'required|exists:categories,id',
            'sub_category_id' => 'nullable|exists:sub_categories,id',
            'division_id' => 'nullable|exists:divisions,id',
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:news,slug',
            'content' => 'required|string',
            'meta_description' => 'nullable|string|max:160',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'status' => 'required|in:published,draft',
            'is_breaking' => 'boolean',
            'is_slider' => 'boolean',
            'allow_comment' => 'boolean'
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'খবরের শিরোনাম অবশ্যই লিখতে হবে।',
            'slug.unique' => 'এই শিরোনামে একটি নিউজ ইতিমধ্যে প্রকাশিত আছে (ডুপ্লিকেট নিউজ)। অনুগ্রহ করে শিরোনাম পরিবর্তন করুন।',
            'category_id.required' => 'একটি ক্যাটাগরি নির্বাচন করুন।',
            'content.required' => 'খবরের বিস্তারিত লেখা অবশ্যই দিতে হবে।',
            'image.image' => 'সঠিক ছবির ফাইল আপলোড করুন।',
            'image.max' => 'ছবির সাইজ সর্বোচ্চ ২ MB হতে পারবে।',
        ];
    }
}
