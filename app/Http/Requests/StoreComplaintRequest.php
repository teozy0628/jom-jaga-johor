<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreComplaintRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'auto_classify' => ['nullable', 'boolean'],
            'category_id' => ['required_without:auto_classify', 'nullable', 'exists:complaint_categories,id'],
            'attraction_id' => ['nullable', 'exists:tourist_attractions,id'],
            'location' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'images' => ['required', 'array', 'min:1', 'max:5'],
            'images.*' => ['required', 'file', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'], // Max 5MB per image
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required_without' => 'Please select an issue category or enable AI Auto-Detection.',
            'category_id.exists' => 'The selected issue category is invalid.',
            'location.required' => 'Please enter the location address or landmark.',
            'latitude.required' => 'Please pinpoint the GPS location on the interactive map.',
            'longitude.required' => 'Please pinpoint the GPS location on the interactive map.',
            'description.required' => 'Please provide detailed remarks about the vandalism or issue.',
            'description.min' => 'The issue description must be at least 10 characters.',
            'images.required' => 'Please upload at least one photo as evidence.',
            'images.min' => 'Please upload at least one photo as evidence.',
            'images.max' => 'You can upload a maximum of 5 evidence photos.',
            'images.*.image' => 'Each uploaded file must be a valid image.',
            'images.*.mimes' => 'Allowed image formats are JPEG, PNG, JPG, and WEBP.',
            'images.*.max' => 'Each photo must not exceed 5MB.',
        ];
    }
}
