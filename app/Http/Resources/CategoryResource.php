<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'color' => $this->color,
            'description' => $this->description,
            'priority' => (int) $this->order,
            'featured' => (bool) $this->featured,
            'parent_id' => $this->parent_id,
            'image_url' => $this->getFirstMediaUrl('image'),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Relations
            'sub_categories' => self::collection($this->whenLoaded('subCategories')),
        ];
    }
}
