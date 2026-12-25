<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BaseModel extends Model
{
    protected $guarded = [];

    public function toArray(): array
    {
        $array = parent::toArray();
        if (isset($this->attributes['id'])) {
            $array['_id'] = (string) $this->attributes['id'];
        }
        if (isset($this->attributes['created_at']) && !isset($array['createdAt'])) {
            $array['createdAt'] = $this->created_at ? (is_string($this->created_at) ? $this->created_at : $this->created_at->toISOString()) : (string)$this->attributes['created_at'];
        }
        if (isset($this->attributes['updated_at']) && !isset($array['updatedAt'])) {
            $array['updatedAt'] = $this->updated_at ? (is_string($this->updated_at) ? $this->updated_at : $this->updated_at->toISOString()) : (string)$this->attributes['updated_at'];
        }
        return $array;
    }
}
