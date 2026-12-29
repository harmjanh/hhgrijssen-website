<?php

/*
|--------------------------------------------------------------------------
| YouTube Data API v3 Configuration
|--------------------------------------------------------------------------
|
| Configuration for the official Google API Client Library for YouTube
| API key can be acquired from: https://console.developers.google.com
*/

return [
    'api_key' => env('YOUTUBE_API_KEY', 'YOUR_API_KEY'),
    'channel_id' => env('YOUTUBE_CHANNEL_ID', null),
    'application_name' => env('YOUTUBE_APPLICATION_NAME', 'Church Website'),
    'yt_dlp_path' => env('YT_DLP_PATH', '/opt/homebrew/bin/yt-dlp'),
    'ffmpeg_path' => env('FFMPEG_PATH'), // Only needed when ffmpeg is not in the PATH
    'cookies_path' => env('YT_DLP_COOKIES_PATH'), // Netscape cookies file, needed for private videos

    // OAuth 2.0 Configuration for private video access
    'oauth' => [
        'client_id' => env('YOUTUBE_OAUTH_CLIENT_ID'),
        'client_secret' => env('YOUTUBE_OAUTH_CLIENT_SECRET'),
        'redirect_uri' => env('YOUTUBE_OAUTH_REDIRECT_URI', 'http://localhost:8080/youtube/oauth/callback'),
        'scopes' => [
            'https://www.googleapis.com/auth/youtube.readonly',
            'https://www.googleapis.com/auth/youtube.force-ssl'
        ],
        'access_type' => 'offline',
        'prompt' => 'consent', // Always returns a refresh token
    ],

    // Automatically create broadcasts and change the visibility of services
    'automation' => [
        'enabled' => (bool) env('YOUTUBE_AUTOMATION_ENABLED', false),
        'days_before' => (int) env('YOUTUBE_BROADCAST_DAYS_BEFORE', 3),
        'hours_public_after' => (int) env('YOUTUBE_HOURS_PUBLIC_AFTER', 2),
        'audio_wait_hours' => (int) env('YOUTUBE_AUDIO_WAIT_HOURS', 4), // Extra time before a video without audio becomes private
        'visibility_after' => env('YOUTUBE_VISIBILITY_AFTER', 'private'), // private or unlisted
        'stream_id' => env('YOUTUBE_STREAM_ID'), // Default: the stream of the last broadcast
    ],

    // Token storage configuration
    'token_storage' => [
        'type' => 'file', // 'file' or 'database'
        'path' => 'youtube-tokens.json',
    ],
];
