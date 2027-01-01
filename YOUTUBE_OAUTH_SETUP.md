# YouTube OAuth 2.0 Setup Guide

This guide will help you set up OAuth 2.0 authentication for accessing private YouTube videos through the YouTube Data API v3.

## Prerequisites

1. A Google Cloud Platform account
2. A YouTube channel with private videos
3. Laravel application with the Google API Client Library installed

## Step 1: Create Google Cloud Project

1. Go to the [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select an existing one
3. Enable the YouTube Data API v3:
   - Go to "APIs & Services" > "Library"
   - Search for "YouTube Data API v3"
   - Click "Enable"

## Step 2: Create OAuth 2.0 Credentials

1. Go to "APIs & Services" > "Credentials"
2. Click "Create Credentials" > "OAuth 2.0 Client IDs"
3. Select "Web application" as the application type
4. Configure the OAuth consent screen if prompted:
   - Choose "External" user type
   - Fill in the required fields (App name, User support email, Developer contact)
   - Add your domain to authorized domains
5. Set up the OAuth client:
   - **Name**: Give your OAuth client a descriptive name
   - **Authorized JavaScript origins**: Add your application URL (e.g., `http://localhost:8080`)
   - **Authorized redirect URIs**: Add `http://localhost:8080/youtube/oauth/callback`
6. Click "Create"
7. Copy the **Client ID** and **Client Secret**

## Step 3: Configure Environment Variables

Add the following variables to your `.env` file:

```env
# YouTube API Configuration
YOUTUBE_API_KEY=your_youtube_api_key_here
YOUTUBE_CHANNEL_ID=your_youtube_channel_id_here
YOUTUBE_APPLICATION_NAME="Church Website"

# YouTube OAuth 2.0 Configuration (Required for private videos)
YOUTUBE_OAUTH_CLIENT_ID=your_oauth_client_id_here
YOUTUBE_OAUTH_CLIENT_SECRET=your_oauth_client_secret_here
YOUTUBE_OAUTH_REDIRECT_URI=http://localhost:8080/youtube/oauth/callback
```

## Step 4: Get Your YouTube Channel ID

1. Go to your YouTube channel
2. The channel ID is in the URL: `https://www.youtube.com/channel/YOUR_CHANNEL_ID`
3. Or use the YouTube Data API to find it programmatically

## Step 5: Connect the channel

1. Log in to the website as an admin and open **Services** > **YouTube koppelen** (`/youtube/oauth/redirect`).
2. Choose the Google account (or brand account) that manages the channel in `YOUTUBE_CHANNEL_ID`. Other channels are refused.
3. Grant the permissions. The token is saved automatically and refreshed when needed.

The OAuth consent screen must have publishing status **In production**. With status **Testing** the connection expires after 7 days.

## Automation

Set `YOUTUBE_AUTOMATION_ENABLED=true` to run these commands automatically. The scheduler must be running.

| Command | Purpose |
| --- | --- |
| `youtube:sync` | Fetches the videos of the channel |
| `youtube:create-broadcasts` | Creates a broadcast for services that have no YouTube link 3 days in advance |
| `youtube:update-pastors` | Updates the `Voorganger:` line in the description of upcoming broadcasts when the pastor changes |
| `youtube:download-audio` | Saves the audio of a finished service as mp3 for the sermon archive; the video is not kept |
| `youtube:update-visibility` | Makes videos public before the service and private 2 hours after it (checked every 10 minutes) |

All except `youtube:sync` accept `--dry-run`, which only shows what would change, and `--service=<id>` to process a single service.

### Audio of private videos

Private videos cannot be downloaded. When the audio of a private video is requested, the video is made unlisted, downloaded, and made private again, also when the download fails. `youtube:restore-private` runs every 10 minutes, even when the automation is off, to repair videos that stayed unlisted because a download was interrupted. Videos are not made unlisted when `YT_DLP_COOKIES_PATH` is set.

### Restoring lost services

`php artisan youtube:restore-services` recreates past services that are missing from the agenda, based on the date, time and `Voorganger:` line of the synced videos. It only adds services: it shows a list and asks for confirmation first. Run `youtube:sync` and `app:create-services-command` before it. Use `--from=YYYY-MM-DD` to change the start date (default 2026-01-01) and `--dry-run` to only show the list.

- Services are all items in the agenda 'Kerktijden', and items in 'Erediensten' with a pastor in the title. Titles with 'vereniging' or 'collectemunten' are never services.
- Funerals and weddings ('Rouwdienst', 'Huwelijksdienst') get an unlisted broadcast. Their visibility is not changed afterwards.
- A broadcast that already exists at the same start time is linked instead of duplicated.
- New broadcasts copy the stream, settings and description of the latest broadcast. Set `YOUTUBE_STREAM_ID` to use a fixed stream.
- A video becomes private only after its audio is saved. If that keeps failing, it becomes private `YOUTUBE_AUDIO_WAIT_HOURS` (4) hours later anyway and the error is reported.
- Audio is fetched for regular services only, not for funerals, weddings or services set to unlisted or private.
- Downloads run on the queue connection `media`; Horizon must be restarted after a deploy. The server needs `yt-dlp` (up to date) and `ffmpeg`.
- Each change is applied once, so a later change in YouTube Studio is kept. Services that ended more than about a week ago are left alone.
- 'Zichtbaarheid op YouTube' on a service overrides the automatic visibility.

## Step 6: Sync Private Videos

After authentication, you can sync your private YouTube videos:

```bash
# Sync with default settings (processes immediately)
php artisan youtube:sync

# Sync with custom channel ID
php artisan youtube:sync --channel-id=YOUR_CHANNEL_ID

# Sync with custom number of videos
php artisan youtube:sync --max-results=100

# Dispatch jobs to queue for background processing
php artisan youtube:sync --queue

# Combine options
php artisan youtube:sync --channel-id=YOUR_CHANNEL_ID --max-results=500 --queue
```

## Command Options

- `--channel-id`: Specify a different YouTube channel ID
- `--max-results`: Set the maximum number of videos to sync (default: 700)
- `--queue`: Dispatch jobs to queue instead of processing immediately

## Processing Modes

### Immediate Processing
By default, videos are processed immediately during the sync command. This is suitable for smaller batches.

### Queue Processing
Use the `--queue` flag to dispatch jobs to the queue system for background processing. This is recommended for large batches (500+ videos).

```bash
# Dispatch to queue
php artisan youtube:sync --queue

# Process queued jobs
php artisan queue:work
```

## Memory Efficiency

The system uses PHP generators to process videos efficiently:
- Videos are processed in batches of 50 (YouTube API limit)
- Memory usage remains constant regardless of total video count
- Progress is tracked and displayed during processing

## Troubleshooting

### Common Issues

1. **"OAuth 2.0 authentication is required"**
   - Connect again via **Services** > **YouTube koppelen**

2. **"Channel not found"**
   - Verify your channel ID is correct
   - Ensure the channel exists and is accessible

3. **"Invalid redirect URI"**
   - Check that the redirect URI in your OAuth client matches the one in your `.env` file
   - Ensure the URI is added to authorized redirect URIs in Google Cloud Console

4. **"Access token expired"**
   - The system will automatically refresh tokens, but if it fails, connect again via **Services** > **YouTube koppelen**

5. **"Insufficient permissions"**
   - Ensure you've granted the necessary scopes during OAuth flow
   - Check that your OAuth consent screen is properly configured

### Token Storage

Tokens are stored securely in `storage/app/private/youtube-tokens.json`. This file contains:
- Access token
- Refresh token
- Token expiration time
- Scopes granted

**Important**: Keep this file secure and don't commit it to version control.

## Security Considerations

1. **Never commit tokens to version control**
2. **Use HTTPS in production**
3. **Regularly rotate OAuth credentials**
4. **Monitor API usage and quotas**
5. **Implement proper error handling**

## API Quotas

The YouTube Data API v3 has daily quotas:
- 10,000 units per day (default)
- Each API call consumes different amounts of units
- Monitor your usage in the Google Cloud Console

## Support

If you encounter issues:
1. Check the Laravel logs: `storage/logs/laravel.log`
2. Verify your OAuth configuration
3. Test with a simple API call first
4. Check Google Cloud Console for API errors

## Production Deployment

For production:
1. Update redirect URIs to use your production domain
2. Use HTTPS for all OAuth URLs
3. Set up proper error monitoring
4. Consider implementing token refresh logic
5. Use environment-specific OAuth credentials
