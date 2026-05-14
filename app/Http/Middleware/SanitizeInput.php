<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Middleware to sanitize user input and prevent XSS attacks
 * Implements Requirement 24.9: Input sanitization
 */
class SanitizeInput
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Sanitize all input data
        $input = $request->all();
        
        array_walk_recursive($input, function (&$value) {
            if (is_string($value)) {
                // Remove potentially dangerous HTML tags and scripts
                $value = $this->sanitizeString($value);
            }
        });
        
        // Replace the request input with sanitized data
        $request->merge($input);
        
        return $next($request);
    }
    
    /**
     * Sanitize a string value
     *
     * @param string $value
     * @return string
     */
    protected function sanitizeString(string $value): string
    {
        // Strip tags except allowed ones
        $allowedTags = '<p><br><strong><em><u><a><ul><ol><li><h1><h2><h3><h4><h5><h6>';
        $value = strip_tags($value, $allowedTags);
        
        // Convert special characters to HTML entities
        $value = htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8', false);
        
        // Remove any remaining script tags
        $value = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $value);
        
        // Remove javascript: protocol from links
        $value = preg_replace('/javascript:/i', '', $value);
        
        // Remove on* event handlers
        $value = preg_replace('/\s*on\w+\s*=\s*["\']?[^"\']*["\']?/i', '', $value);
        
        return $value;
    }
}
