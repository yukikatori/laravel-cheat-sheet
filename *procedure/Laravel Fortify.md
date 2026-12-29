### 認証機能の実装（Fortify）

https://lms.coachtech.site/v2/user/01jk3m1df0x0tj5hx5w651hmrp/curriculums/01kjeb9gkn2p45p12c189q7xf9/chapters/01kjeb9grc70kpnddcqxawwe7q/sections/01kjeb9grk6pqjrdv8ygs7mf94/ - Laravel Fortifyのインストール - Fortifyの設定ファイルとサービスプロバイダを公開 - config/app.php の providers 配列にFortifyServiceProviderを追加 - config/fortify.php を開き、ログイン後のリダイレクト先を - RouteServiceProvider::HOME を参照するように変更 - app/Providers/FortifyServiceProvider.php を編集し、認証ビューを設定

※ 教材の手順ではプロジェクトとFotifyのバージョンが合わないことがあるので注意

### パスワード再設定実装

今の設定では、再設定機能の有効化と、パスワード更新処理の登録は済んでいます。 次は「画面2つ・ログイン画面からのリンク・メール受信環境」を用意する流れです。Fortify公式の説明

1. 再設定用の画面を2つ作る

    今のログイン画面と同じ <x-guest-layout> を使うと、見た目を揃えられます。

    | 作成するファイル                               | 内容                                           |
    | ---------------------------------------------- | ---------------------------------------------- |
    | resources/views/auth/forgot-password.blade.php | メールアドレスを入力し、再設定リンクを送信する |
    | resources/views/auth/reset-password.blade.php  | 新しいパスワードと確認用パスワードを入力する   |

    フォームの設定は次のとおりです。

    | 項目     | 送信依頼画面            | パスワード再設定画面                          |
    | -------- | ----------------------- | --------------------------------------------- |
    | method   | POST                    | POST                                          |
    | action   | route('password.email') | route('password.update')                      |
    | 送信項目 | email                   | token・email・password・password_confirmation |

    両方に @csrf とエラー表示を用意します。送信依頼画面には、成功時の session('status') も表示しましょう。パスワードはエラー後も再表示しません。

2. Fortifyに表示するビューを登録する

    FortifyServiceProvider の boot() に、ログイン画面と同じ要領で追加します。

    Fortify::requestPasswordResetLinkView(function () {
    return view('auth.forgot-password');
    });

Fortify::resetPasswordView(function (Request $request) {
return view('auth.reset-password', [
'token' => $request->route('token'),
'email' => $request->query('email'),
]);
});

再設定画面では、受け取った $token をhidden入力に、$email をメールアドレス欄に設定します。ルートはFortifyが用意するので、web.phpへの追加は不要です。3. ログイン画面にリンクを追加する

リンク先は次のルートです。

   <a href="{{ route('password.request') }}">
    パスワードをお忘れの方
</a>
4. 開発用メール環境を用意する

現在の compose.yaml にはMailpitがありません。Mailpitを追加すれば、実際のメールアドレスへ送らずに、ブラウザで再設定メールを確認できます。

設定の対応は次のようになります。

- Laravelからの送信先：mailpit:1025
- メールを見る画面：通常 http://localhost:8025
- APP_URL：ブラウザで開くLaravelのURLと一致させる

最初は MAIL_MAILER=log でメールをログへ出す方法もありますが、操作を確認するならMailpitが分かりやすいです。5. 日本語表示と動作を確認する

入力エラーの lang/ja/validation.php に加えて、再設定の成功・失敗メッセージ用に lang/ja/passwords.php を用意します。

最後に、次を確認します。

- 登録済みメールアドレスに再設定リンクが届く。
- 確認用パスワードが一致しないとエラーになる。
- 再設定後、新しいパスワードでログインできる。
- 古いパスワードと、使用済みの再設定リンクが使えなくなる。

変更するのは compose.yaml と .env です。config/mail.php は環境変数を読む設定になっているので、そのままで大丈夫です。

###　Mailpit設定

1. compose.yaml にMailpitを追加する

    services: の中で、mysql・phpmyadmin と同じ階層に追加します。

    mailpit:
    image: 'axllent/mailpit:latest'
    ports:
    - '127.0.0.1:${FORWARD_MAILPIT_DASHBOARD_PORT:-8025}:8025'
      networks:
    - sail

    LaravelからMailpitへの通信はDocker内で行うため、SMTP用の1025をホストへ公開する必要はありません。8025はブラウザでメールを確認するためのポートです。

2. .env のメール設定を変更する

    同じ項目があれば、その行を書き換えてください。

    MAIL_MAILER=smtp
    MAIL_HOST=mailpit
    MAIL_PORT=1025
    MAIL_USERNAME=null
    MAIL_PASSWORD=null
    MAIL_ENCRYPTION=null
    MAIL_FROM_ADDRESS=hello@example.com
    MAIL_FROM_NAME="${APP_NAME}"

    MAIL_HOST は、追加したサービス名の mailpit にします。

    今のアクセス先が http://localhost なので、こちらも確認します。

    APP_URL=http://localhost

3. 起動して設定を反映する

    バックエンドで実行します。

    sail up -d mailpit
    sail artisan config:clear

4. メールを確認する

    ブラウザで Mailpit を開きます。

    次に、パスワード再設定画面で登録済みユーザーのメールアドレスを入力して送信してください。Mailpitに届いたメールから、再設定リンクを開けます。

### メール本文の日本語化

メール本文の日本語化は、翻訳ファイル lang/ja.json を追加する方法が使えます。

現在、config/app.php の locale はすでに ja です。英語のままなのは、対応する翻訳がまだないためです。

バックエンドの lang/ja.json に、次の内容を用意してください。lang/ja/ の中ではなく、その隣に作ります。

{
"Hello!": "こんにちは。",
"Reset Password Notification": "パスワード再設定のご案内",
"You are receiving this email because we received a password reset request for your account.": "パスワード再設定のリクエストを受け付けました。",
"Reset Password": "パスワードを再設定する",
"This password reset link will expire in :count minutes.": "このリンクの有効期限は:count分です。",
"If you did not request a password reset, no further action is required.": "お心当たりがない場合は、このメールを破棄してください。",
"Regards,": "よろしくお願いいたします。",
"If you're having trouble clicking the \":actionText\" button, copy and paste the URL below\ninto your web browser:": "「:actionText」ボタンを押せない場合は、以下のURLをブラウザにコピーして開いてください。"
}

左側はLaravelが使っている英語の原文なので、そのままにします。:count・:actionText は、実際の値に置き換わる部分です。

追加後、再設定メールを新しく送信して確認してください。Mailpitに届いている過去のメールは英語のままです。

なお、役割は次のように分かれます。

| ファイル               | 対象                                                   |
| ---------------------- | ------------------------------------------------------ |
| lang/ja.json           | 今回のメール件名・本文など                             |
| lang/ja/passwords.php  | 「再設定リンクを送信しました」など画面の結果メッセージ |
| lang/ja/validation.php | 必須・入力形式などのエラー                             |

メール上部の「Laravel」というアプリ名は、.env の APP_NAME で変更できます。

### lang/ja/passwords.php

<?php

return [
    'reset' => 'パスワードを再設定しました。',
    'sent' => 'パスワード再設定用のリンクをメールで送信しました。',
    'throttled' => 'しばらく時間をおいてから、もう一度お試しください。',
    'token' => '再設定リンクが無効、または有効期限が切れています。',
    'user' => 'このメールアドレスに該当するユーザーが見つかりません。',
];
