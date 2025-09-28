<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Photo extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'task_id',
        'file_path',
        'file_name',
        'caption',
        'taken_at',
        'file_size',
        'mime_type',
        'is_before',
        'is_after',
    ];

    protected $casts = [
        'taken_at' => 'datetime',
        'file_size' => 'integer',
        'is_before' => 'boolean',
        'is_after' => 'boolean',
    ];

    /**
     * Get the project this photo belongs to
     */
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * Get the task this photo belongs to (optional)
     */
    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Get full URL for the photo
     */
    public function getUrlAttribute()
    {
        return asset('storage/' . $this->file_path);
    }

    /**
     * Get thumbnail URL
     */
    public function getThumbnailUrlAttribute()
    {
        $pathInfo = pathinfo($this->file_path);
        $thumbnailPath = $pathInfo['dirname'] . '/thumbnails/' . $pathInfo['filename'] . '_thumb.' . $pathInfo['extension'];
        
        if (file_exists(storage_path('app/public/' . $thumbnailPath))) {
            return asset('storage/' . $thumbnailPath);
        }
        
        return $this->url;
    }

    /**
     * Format file size for display
     */
    public function getFormattedFileSizeAttribute()
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        
        for ($i = 0; $bytes > 1024; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, 2) . ' ' . $units[$i];
    }
}