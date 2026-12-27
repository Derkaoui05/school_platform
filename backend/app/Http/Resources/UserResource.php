<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'birth_date' => $this->birth_date?->toDateString(),
            'cin' => $this->cin,
            'phone' => $this->phone,
            'role' => $this->role?->value,
            'locale' => $this->locale,
            'is_active' => $this->is_active,
            'professor' => $this->whenLoaded('professor', fn () => $this->professor ? [
                'id' => $this->professor->id,
                'employee_code' => $this->professor->employee_code,
                'specialty' => $this->professor->specialty,
                'phone' => $this->professor->phone,
            ] : null),
            'student' => $this->whenLoaded('student', fn () => $this->student ? [
                'id' => $this->student->id,
                'student_code' => $this->student->student_code,
                'phone' => $this->student->phone,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
