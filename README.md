# Ncloud Mailer for Laravel 5

> **⚠️ 이 패키지는 더 이상 유지보수하지 않습니다 (abandoned).** 대신 [daworks/simple-n-easy-notification-service](https://github.com/Daworks/simple-n-easy-notification-service)를 사용하세요.
>
> ```bash
> composer require daworks/simple-n-easy-notification-service
> ```
>
> Ncloud Cloud Outbound Mailer가 Simple & Easy Notification Service(SENS)로 통합되어, 기존 v1 메일 API는 SENS로 이관된 프로젝트에서만 이관 후 12개월 동안 쓸 수 있습니다.
>
> 새 패키지는 Laravel 11~13을 지원합니다. 앱을 Laravel 11 이상으로 올린 뒤 옮기세요.

이 패키지는 Laravel 5.x에서 Ncloud Cloud Outbound Mailer를 사용할 수 있게 해주는 메일러 드라이버입니다.


### 요구사항

- PHP 7.2 이상
- Laravel 5.x


### 설치

Composer를 통해 패키지를 설치하세요:

````
composer require daworks/ncloud-mailer-for-laravel5
````


### 설정

1. `config/app.php` 파일의 `providers` 배열에 서비스 프로바이더를 추가하세요:

```php
'providers' => [
    // ...
    Daworks\NcloudMailer\NcloudMailerServiceProvider::class,
],
```

2. `config/services.php` 파일에 `ncloud` 설정을 추가하세요. 인증 정보는 ncloud에 로그인 후 계정 관리 > 인증키 관리 탭에 있는 Access Key ID와 Secret Key를 입력하세요.

```php
'ncloud' => [
    'auth_key' => 'your-ncloud-auth-key',
    'service_secret' => 'your-ncloud-service-secret',
],
```

3. `config/mail.php` 파일에서 `driver`를 `ncloud`로 설정하세요:

```php
'driver' => 'ncloud',
```

### 사용

일반적인 Laravel 메일 기능을 그대로 사용하면 됩니다. 예:

- Mailable을 이용하여 발송
```php
Mail::to($request->user())->send(new OrderShipped($order));
```

- Notification을 이용하여 발송
```php
Notification::route('mail', 'your@email.com')->notify(new TestNotification());
```
