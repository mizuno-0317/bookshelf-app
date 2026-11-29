<?php

namespace App\Http\Resources\Api\v1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'author' => $this->author,
            'published_date' => $this->published_date->toIso8601String(),
            'image_url' => $this->image_url,
            'isbn' => $this->isbn,
            'description' => $this->description,
            'genres' => $this->genres->map(function ($genre) {
                return [
                    'id' => $genre->id,
                    'name' => $genre->name,
                ];
            }),
            'average_rating' => $this->reviews_avg_rating,
            'review_count' => $this->reviews_count,
        ];
    }
}
