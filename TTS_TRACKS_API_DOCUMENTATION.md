# TTS Tracks API

The track catalog keeps categories and tracks separate. One category, such as
`Quit Smoking`, can contain any number of named TTS tracks.

## List or search tracks

`GET /api/tts/tracks`

Authentication: Sanctum bearer token.

Optional query parameters:

| Parameter | Description |
| --- | --- |
| `category_id` | Exact source category ID |
| `category` | Exact category name, for example `Quit Smoking` |
| `search` | Case-insensitive search across track and category names |
| `language` | Exact locale, for example `en-US` |
| `limit` | Result limit from 1 to 100; defaults to 50 |

Example:

```http
GET /api/tts/tracks?category=Quit%20Smoking&search=brain&language=en-US
Authorization: Bearer <token>
```

Example response:

```json
{
  "data": [
    {
      "id": 16,
      "track_name": "Brain & Nervous System Balance",
      "category": {
        "id": 4,
        "name": "Quit Smoking"
      },
      "language": "en-US",
      "speaker": "en-US-AriaNeural",
      "message_count": 10,
      "audio_count": 10,
      "has_access": true,
      "audio_urls": ["https://..."]
    }
  ],
  "meta": {
    "count": 1,
    "filters": {
      "category": "Quit Smoking",
      "search": "brain",
      "language": "en-US"
    }
  }
}
```

Locked tracks remain searchable, but `audio_urls` is empty unless the user has
category access (or is an administrator).

For backward compatibility, legacy rows named `Quit Smoking - Track Name` are
returned under the existing `Quit Smoking` parent category. The response keeps
`source_category_id` so older product links remain traceable while the app uses
the normalized parent category ID and name.
