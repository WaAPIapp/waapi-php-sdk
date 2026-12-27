# WaAPI PHP Package

[![Latest Version on Packagist](https://img.shields.io/packagist/v/waapi/waapi-php-sdk.svg?style=flat-square)](https://packagist.org/packages/waapi/waapi-php-sdk)
[![Total Downloads](https://img.shields.io/packagist/dt/waapi/waapi-php-sdk.svg?style=flat-square)](https://packagist.org/packages/waapi/waapi-php-sdk)
---


<a name="section-1"></a>

## Introduction

 PHP package to easily interact with [waapi.app](https://waapi.app).


## Installation

### Composer

```shell
composer require waapi/waapi-php-sdk
```

## Usage

### Initial Setup

```php
use WaAPI\WaAPISdk\WaAPISdk;

$apiToken = 'xxxxxxxxxxxxxxxxxxxxxx';
$sdk = new WaAPISdk($apiToken);
```

### Check if WhatsApp API is available

```php
$isAvailable = $sdk->isApiAvailable();
```

### Create a new instance

```php
// Create a basic instance
$instance = $sdk->createInstance();
$instanceId = $instance->id;

// Create an instance with a name and webhook
$instance = $sdk->createInstance(
    name: 'My Instance',
    webhookUrl: 'https://my.url.com/webhook/handler',
    webhookEvents: ['message', 'ready', 'qr']
);
```

### Get an existing instance

```php
$instanceId = 10; //you need to know your instance id at this point
$instance = $sdk->getInstance($instanceId);
```

### Update an existing instance

```php
$instanceId = 10; //you need to know your instance id at this point

//if a subscribed event occurs, this url will be requested with the event data
//can also be null if you do not want to receive webhooks
$webhookUrl = '';
$subscribedEvents = ['', '']; //can also be null or an empty array

$sdk->updateInstance($instanceId, $webhookUrl, $subscribedEvents);

// You can also update the instance name
$sdk->updateInstance($instanceId, name: 'New Name');

//if you have an instance object, you can also use the following method
$instance = $sdk->getInstance($instanceId);
$instance->update($webhookUrl, $subscribedEvents);
```

### Delete an existing instance

```php
$instanceId = 10; //you need to know your instance id at this point
$sdk->deleteInstance($instanceId);

//if you have an instance object, you can also use the following method to delete this instance
$instance = $sdk->getInstance($instanceId);
$instance->delete();
```

### Get the QR-Code

After creating a new instance, you need to connect your WhatsApp phone number with this instance.
With the following code, you are able to receive the current QR-Code.

```php
$instanceId = 10; //you need to know your instance id at this point
$response = $sdk->getInstanceClientQrCode($instanceId);

//if you have an instance object, you can also use the convenience method
$instance = $sdk->getInstance($instanceId);
$response = $instance->clientQrCode();

// The QR code as a base64 image string (data:image/png;base64,…).
// Set this string in the src attribute of a <img src=””> html tag.
$qrCode = $response->qrCode;
```

### Get the instance status

An instance always has a status.

| Status         | Description                                                                                     |
|:---------------|:------------------------------------------------------------------------------------------------|
| booting        | The node is starting the instance. The status will change to `loading_screen` soon.             |
| loading_screen | The instance is starting WhatsApp Web. The status will change to `qr` or `ready` soon.          |
| qr             | The instance needs to be connected with a WhatsApp phone number. You can fetch the QR code now. |
| authenticated  | The connection via the QR code was successful. The status will change to `ready` soon.          |
| auth_failure   | The connection via the QR code failed or WhatsApp Web is down.                                  |
| ready          | The instance is ready to use. You are able to execute actions and send messages.                |
| disconnected   | Disconnected from WhatsApp Web                                                                  |

```php
$instanceId = 10; //you need to know your instance id at this point
$response = $sdk->getInstanceClientStatus($instanceId);

//if you have an instance object, you can also use the convenience method
$instance = $sdk->getInstance($instanceId);
$response = $instance->clientStatus();

$instanceStatus = $response->instanceStatus;
```

### Get information about an existing instance

```php
$instanceId = 10; //you need to know your instance id at this point
$response = $sdk->getInstanceClientInfo($instanceId);

//if you have an instance object, you can also use the convenience method
$instance = $sdk->getInstance($instanceId);
$response = $instance->clientInfo();

//your public name of your WhatsApp profile (your name)
$displayName = $response->displayName;

//the connected WhatsApp phone number (your phone number)
$phoneNumber = $response->formattedNumber;

//profile image url of the connected WhatsApp phone number (your profile picture)
$profileUrl = $response->profilePicUrl;

//a unique identifier for your WhatsApp account / profile / phone number
$whatsAppId = $response->contactId;
```

### Execute actions

Once your instance is in `ready` state, you can execute WhatsApp actions:

```php
$instanceId = 10;

// Send a text message
$result = $sdk->executeInstanceAction($instanceId, 'send-message', [
    'chatId' => '491234567890@c.us',
    'message' => 'Hello from waapi!',
]);

// Send media
$result = $sdk->executeInstanceAction($instanceId, 'send-media', [
    'chatId' => '491234567890@c.us',
    'mediaUrl' => 'https://example.com/image.png',
    'mediaCaption' => 'Check this out!',
]);

// Using the instance object
$instance = $sdk->getInstance($instanceId);
$result = $instance->executeClientAction('send-message', [
    'chatId' => '491234567890@c.us',
    'message' => 'Hello!',
]);
```

Common actions: `send-message`, `send-media`, `send-location`, `send-vcard`, `get-chats`, `get-contacts`, `get-contact-by-id`, `is-registered-user`, `get-number-id`, `send-seen`, `logout`, `reboot`.

For a full list of available actions and their parameters, see the [API documentation](https://waapi.readme.io).

### Send media

`sendMedia()` takes the options of `send-media` by name:

```php
$chatId = '491234567890@c.us';
$video = 'https://example.com/video.mp4';
$image = 'https://example.com/image.png';

// A round video message: a video of at most 60 seconds, without a caption
$sdk->sendMedia($instanceId, $chatId, mediaUrl: $video, asVideoNote: true);

// A video that plays as a GIF: in a loop, without sound
$sdk->sendMedia($instanceId, $chatId, mediaUrl: $video, asGif: true);

// An image, video or voice message that the recipient can open only once
$sdk->sendMedia($instanceId, $chatId, mediaUrl: $image, asViewOnce: true);

// An image with up to 2560 pixels on its longer side instead of 1600
$sdk->sendMedia($instanceId, $chatId, mediaUrl: $image, asHd: true);
```

### Manage labels

Labels exist on business accounts only. The platform picks the color of a new label.

```php
$label = $sdk->createLabel($instanceId, 'VIP')->data; // id, name and hexColor
$labelId = (int) $label['id'];

$sdk->updateLabel($instanceId, $labelId, 'VIP customers');
$sdk->deleteLabel($instanceId, $labelId);
```

### Webhook events

When configuring webhooks, use the `WebhookEvent` class for available event constants:

```php
use WaAPI\WaAPISdk\Resources\WebhookEvent;

$sdk->createInstance(
    name: 'My Instance',
    webhookUrl: 'https://my.url.com/webhook',
    webhookEvents: [
        WebhookEvent::MESSAGE,
        WebhookEvent::READY,
        WebhookEvent::QR,
        WebhookEvent::DISCONNECTED,
    ]
);

// Subscribe to all events
$sdk->createInstance(
    name: 'My Instance',
    webhookUrl: 'https://my.url.com/webhook',
    webhookEvents: WebhookEvent::ALL
);
```

| Event | Description |
|:------|:------------|
| `message` | Fired when you receive a message |
| `message_create` | New message created (sent and received) |
| `message_edit` | A message was edited |
| `message_ack` | Message was read or received |
| `message_reaction` | Reaction sent, received, updated or removed |
| `message_revoke_everyone` | Message deleted for everyone |
| `message_revoke_me` | Message deleted for you only |
| `media_uploaded` | Media file uploaded successfully |
| `qr` | New QR code available |
| `authenticated` | Connection successfully established |
| `auth_failure` | Authentication failed |
| `ready` | Instance is ready to use |
| `disconnected` | Instance was disconnected |
| `loading_screen` | Instance is loading data |
| `change_state` | Connection status changed |
| `group_join` | Someone joined or was added to a group |
| `group_leave` | Someone left or was removed from a group |
| `group_update` | Group information was updated |
| `call` | Incoming call (cannot be handled by API) |
| `vote_update` | Poll vote was updated or removed |

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

## Errors

A successful HTTP exchange is not proof the action happened. The API answers
with two status fields:

| Field | Answers |
|---|---|
| `status` | did the request reach the instance |
| `data.status` | did the instance carry the action out — **the authoritative one** |

A malformed chat ID comes back as HTTP 200 with `status: success` and
`data.status: error`, and nothing was sent. The SDK throws
`FailedActionException` on either envelope, carrying the API's message and
explanation, so neither case reaches you looking like success.

```php
use WaAPI\WaAPISdk\Exceptions\FailedActionException;

try {
    $sdk->executeInstanceAction($instanceId, 'send-message', ['chatId' => $chatId, 'message' => $text]);
} catch (FailedActionException $e) {
    // "incorrect chatId format. ("bogus" is missing a domain, expected <id>@c.us.)"
}
```

When an error caused the refusal, `$e->getErrorClass()` names its class, from the
API's `data.errorClass`. `TypeError`, `ReferenceError` and `ActionError` are internal
errors: the provider is notified.
`ServerStatusCodeError` means the messaging platform rejected the action, for example
because the account lacks the permission or the target no longer exists.
`RequestRefused` means the instance turned the request down, for example because a label
with that name already exists; the exception's message says why. Other values
can appear. It is `null` when the action was refused without an error (invalid input,
no permission for a group).

```php
} catch (FailedActionException $e) {
    if ($e->getErrorClass() === 'ServerStatusCodeError') {
        // rejected by the platform: check permissions and the target before retrying
    }
}
```
