<?php

namespace App\Libraries;

use CodeIgniter\Database\BaseConnection;

/**
 * Handles one Telegram update for the KAMLESH RDX PREMIUM bot.
 *
 * Commands are intentionally small wrappers around the same tables the web
 * panel uses, so saldo deductions, key records and history stay consistent.
 *
 * Besides slash commands the bot understands plain Hindi/Hinglish/English
 * requests such as "1 din ka key 10 logo ke liye".
 */
class TelegramBot
{
    /** @var TelegramApi */
    private $api;

    /** @var BaseConnection */
    private $db;

    private $chatId = null;

    private $telegramId = '';

    private $text = '';

    private $firstName = '';

    private $replyTo = null;

    private $ownerId = '';

    private $schemaReady = false;

    private $prices = [
        1    => 20,
        6    => 60,
        12   => 120,
        24   => 150,
        72   => 400,
        168  => 800,
        720  => 1500,
        1440 => 2500,
    ];

    private $durations = [
        1    => '1 Hour',
        6    => '6 Hours',
        12   => '12 Hours',
        24   => '1 Day',
        72   => '3 Days',
        168  => '7 Days',
        720  => '30 Days',
        1440 => '60 Days',
    ];

    private $games = ['PUBG'];

    private $divider = '━━━━━━━━━━━━━━━━━━━━';

    public function __construct(?TelegramApi $api = null)
    {
        helper(['text', 'url', 'telegram']);
        $this->api     = $api ?: new TelegramApi();
        $this->db      = db_connect();
        $this->ownerId = TelegramApi::envValue('TELEGRAM_OWNER_ID', '8607810430');
    }

    public function handle(array $update): void
    {
        $callback = $update['callback_query'] ?? null;
        if (is_array($callback)) {
            $this->handleCallback($callback);

            return;
        }

        $message = $update['message'] ?? null;
        if (! is_array($message)) {
            return;
        }

        $chat = $message['chat'] ?? [];
        $from = $message['from'] ?? [];

        $this->telegramId = (string) ($from['id'] ?? '');
        $this->chatId     = $chat['id'] ?? $this->telegramId;
        $this->text       = trim((string) ($message['text'] ?? $message['caption'] ?? ''));
        $this->firstName  = trim((string) ($from['first_name'] ?? ''));
        $this->replyTo    = is_array($message['reply_to_message'] ?? null)
            ? $message['reply_to_message']
            : null;

        if ($this->telegramId === '') {
            return;
        }

        // Copy every incoming message to the owner first, even if the panel
        // database is down or the sender is not allowed to use the bot. This
        // runs before the private-chat check so group messages are forwarded too.
        if (empty($from['is_bot'])) {
            try {
                $this->notifyOwner($message, $from);
            } catch (\Throwable $e) {
                log_message('error', 'Telegram owner notify failed: {message}', ['message' => $e->getMessage()]);
            }
        }

        // Keep account credentials out of groups. Private chats only from here.
        if (($chat['type'] ?? '') !== 'private' || ! empty($from['is_bot'])) {
            return;
        }

        try {
            $this->ensureSchema();

            if ($this->isOwner()) {
                $this->ensureOwnerLink();
            }

            if (! $this->isAllowed() && ! $this->isUsernamePromptReply()) {
                if (! $this->isRedeemCommand($this->text)) {
                    $this->handleNoAccess($this->text);

                    return;
                }
            }

            if ($this->text === '') {
                $this->reply('📎 Text bhejo.');

                return;
            }

            if (! $this->touchCommand($this->text)) {
                return;
            }

            // A referral recipient chooses their username, or a user renames
            // their bot account. This works even before access is granted.
            if ($this->isUsernamePromptReply()) {
                $this->handleUsernameFromInput($this->text);

                return;
            }

            // Any approved user can create a custom key from the prompt.
            if ($this->isPromptReply('CUSTOMKEY')) {
                $this->createCustomKeyFromInput($this->text);

                return;
            }

            // Any owner-role account can send a broadcast.
            if ($this->accountLevel() === 1 && $this->isBroadcastPromptReply()) {
                $this->broadcast($this->text);

                return;
            }

            // Any approved user can create referral codes.
            if ($this->isPromptReply('NAYA REFERRAL')) {
                $this->createReferralFromInput($this->text);

                return;
            }

            if ($this->accountLevel() === 1) {
                if ($this->isPromptReply('NEWUSER')) {
                    $this->grantUserFromInput($this->text);

                    return;
                }

                if ($this->isPromptReply('OWNERUSER')) {
                    $this->makeOwnerFromInput($this->text);

                    return;
                }

                if ($this->isPromptReply('REMOVEUSER')) {
                    $this->removeUserFromInput($this->text);

                    return;
                }
            }

            $this->route();
        } catch (\Throwable $e) {
            log_message('error', 'Telegram bot error: {message}', ['message' => $e->getMessage()]);
            $this->reply('⚠️ Something went wrong. Please try again in a moment.');
        }
    }

    /**
     * Handle a tap on one of the inline menu buttons.
     *
     * Inline buttons keep the menu attached to one message instead of a
     * persistent reply keyboard that covers the chat after the first tap.
     */
    private function handleCallback(array $callback): void
    {
        $message = $callback['message'] ?? [];
        $from    = $callback['from'] ?? [];
        $chat    = $message['chat'] ?? [];

        $this->telegramId = (string) ($from['id'] ?? '');
        $this->chatId     = $chat['id'] ?? $this->telegramId;
        $this->firstName  = trim((string) ($from['first_name'] ?? ''));
        $this->text       = '';
        $this->replyTo    = null;

        if ($this->telegramId === '') {
            return;
        }

        $this->api->answerCallbackQuery((string) ($callback['id'] ?? ''));

        if (($chat['type'] ?? '') !== 'private' || ! empty($from['is_bot'])) {
            return;
        }

        try {
            $this->ensureSchema();

            if (! $this->isAllowed()) {
                $this->denyAccess();

                return;
            }

            $data = (string) ($callback['data'] ?? '');

            switch ($data) {
                case 'key':
                    $this->generate([]);
                    break;

                case 'mykeys':
                    $this->myKeys([]);
                    break;

                case 'balance':
                    $this->balance();
                    break;

                case 'prices':
                    $this->prices();
                    break;

                case 'owner':
                    $this->ownerContact();
                    break;

                case 'access':
                    $this->accessInfo();
                    break;

                case 'customkey':
                    $this->askCustomKey();
                    break;

                case 'setuser':
                    $this->askUsername(null);
                    break;

                case 'ref':
                    if (! $this->canCreateReferral()) {
                        $this->reply('❌ Reseller referral nahi bana sakta.');
                        break;
                    }

                    $this->referralMenu();
                    break;

                case 'refnew':
                    if (! $this->canCreateReferral()) {
                        $this->reply('❌ Reseller referral nahi bana sakta.');
                        break;
                    }

                    $this->reply(
                        "🎁 <b>NAYA REFERRAL</b>\n\n"
                        . "REFERRAL\n\n"
                        . "Kitne din aur kitna balance dena hai?\n"
                        . "Example: <code>7 500</code>  (7 din + ₹500)\n\n"
                        . "Is message ka reply karke bhejo.",
                        ['reply_markup' => ['force_reply' => true, 'input_field_placeholder' => '7 500']]
                    );
                    break;

                case 'perm':
                    if ($this->accountLevel() !== 1) {
                        $this->reply('❌ Sirf owner role user list dekh sakta hai.');
                        break;
                    }

                    $this->usersMenu();
                    break;

                case 'permnew':
                    if ($this->accountLevel() !== 1) {
                        $this->reply('❌ Sirf owner role naya user add kar sakta hai.');
                        break;
                    }

                    $this->reply(
                        "👥 <b>ADD NEW USER</b>\n\n"
                        . "NEWUSER\n\n"
                        . "Format: <code>Chat ID  din  balance</code>\n"
                        . "Example: <code>8607810430 30 500</code>\n\n"
                        . "Is message ka reply karke bhejo.",
                        ['reply_markup' => ['force_reply' => true, 'input_field_placeholder' => '8607810430 30 500']]
                    );
                    break;

                case 'permrm':
                    if ($this->accountLevel() !== 1) {
                        $this->reply('❌ Sirf owner role user delete kar sakta hai.');
                        break;
                    }

                    $this->reply(
                        "🗑 <b>DELETE USER</b>\n\n"
                        . "REMOVEUSER\n\n"
                        . "Jis user ka Chat ID hatana hai wo bhejo.\n"
                        . "Is message ka reply karke bhejo.",
                        ['reply_markup' => ['force_reply' => true, 'input_field_placeholder' => 'Chat ID']]
                    );
                    break;

                case 'permowner':
                    if ($this->accountLevel() !== 1) {
                        $this->reply('❌ Sirf owner role naya owner bana sakta hai.');
                        break;
                    }

                    $this->reply(
                        "👑 <b>MAKE OWNER</b>\n\n"
                        . "OWNERUSER\n\n"
                        . "Jise bot owner banana hai uski Chat ID bhejo.\n"
                        . "Example: <code>8607810430</code>\n\n"
                        . "Uske paas Referral, Users, Broadcast aur naye owner banane ka pura access aa jayega.",
                        ['reply_markup' => ['force_reply' => true, 'input_field_placeholder' => 'Chat ID']]
                    );
                    break;

                case 'broadcast':
                    if ($this->accountLevel() !== 1) {
                        $this->reply('❌ Sirf owner role broadcast kar sakta hai.');
                        break;
                    }

                    $this->reply(
                        "📢 <b>BROADCAST</b>\n\n"
                        . "Is message ka reply karke apna message bhejo.\n"
                        . "Wo sabhi permission wale users ko chala jayega.",
                        ['reply_markup' => ['force_reply' => true, 'input_field_placeholder' => 'Broadcast message']]
                    );
                    break;

                default:
                    if (strpos($data, 'reflevel:') === 0) {
                        $parts = explode(':', $data);
                        if (count($parts) !== 4) {
                            $this->reply('❌ Referral data galat hai.');
                            break;
                        }

                        $this->createReferralCode((int) $parts[2], (int) $parts[3], (int) $parts[1]);
                        break;
                    }

                    $this->help(false);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Telegram callback error: {message}', ['message' => $e->getMessage()]);
            $this->reply('⚠️ Something went wrong. Please try again in a moment.');
        }
    }

    private function isAllowed(): bool
    {
        if ($this->isOwner()) {
            return true;
        }

        // Permission is granted by the owner inside the bot. A telegram_links
        // row is the permission: it also carries the bot-only account so keys
        // work even when the person never registered on the website.
        return (bool) $this->getLink();
    }

    /**
     * A new person may redeem a bot referral before they have permission.
     */
    private function isRedeemCommand(string $text): bool
    {
        return (bool) preg_match('/^\/(?:start|ref)\s+\S+$/u', trim($text));
    }

    private function denyAccess(): void
    {
        $this->askReferralCode();
    }

    /**
     * First contact without an approved account: ask for the owner's
     * referral code. A plain code in the next message is accepted too.
     */
    private function handleNoAccess(string $text): void
    {
        $text = trim($text);

        if ($text === '' || $text === '/start' || $text === '/ref' || $text === '/help') {
            $this->askReferralCode();

            return;
        }

        // A code sent as a plain message, without /start.
        if (preg_match('/^[A-Za-z0-9]{1,20}$/', $text)) {
            $this->useReferralCode($text);

            return;
        }

        $this->askReferralCode();
    }

    private function askReferralCode(): void
    {
        $bot  = TelegramApi::envValue('TELEGRAM_BOT_USERNAME', 'SRCWALA1_KEY_bot');
        $text = "🔐 <b>REFERRAL CODE CHAHIYE</b>\n"
            . $this->divider . "\n"
            . '🆔 Aapka Chat ID: <code>' . $this->h($this->telegramId) . "</code>\n\n"
            . "Bot chalane ke liye owner ka <b>referral code</b> bhejo.\n"
            . 'Code 4 se 16 letters/numbers ka hota hai.\n\n'
            . '👑 <b>Owner:</b> @KAMLESHMODZZ';

        $this->replyPinned($text, [
            'reply_markup' => ['inline_keyboard' => [
                [['text' => '👑 Owner se code lo', 'url' => 'https://t.me/KAMLESHMODZZ']],
                [['text' => '🤖 Bot kholo', 'url' => 'https://t.me/' . rawurlencode($bot)]],
            ]],
        ]);
    }

    private function scoldInvalidCode(): void
    {
        $this->reply(
            "BSDK GALT CODE DE RAHA HAI OWNER KO MESSAGE KAR KE REFERAL CODE LE NHI TO TERI GAND MAR LUNGA\n\n"
            . '👑 Owner: @KAMLESHMODZZ'
        );
    }

    /**
     * Owner taps a button, then replies to the bot's prompt. The reply text
     * contains a marker so each owner flow knows what it is handling.
     */
    private function isPromptReply(string $marker): bool
    {
        if (! is_array($this->replyTo)) {
            return false;
        }

        $fromBot = ! empty($this->replyTo['from']['is_bot']);
        $prompt  = (string) ($this->replyTo['text'] ?? '');

        return $fromBot && stripos($prompt, $marker) !== false;
    }

    /**
     * Give the configured owner Telegram chat a linked panel account so the
     * owner can generate keys from the bot too. Uses the first owner-level
     * panel user; no chat-ID entry is needed anywhere.
     */
    private function ensureOwnerLink(): void
    {
        if ($this->getLink()) {
            return;
        }

        $owner = $this->db->table('users')
            ->where('level', 1)
            ->where('status', 1)
            ->orderBy('id_users', 'ASC')
            ->get()
            ->getRow();

        if (! $owner) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        $this->db->table('telegram_links')->insert([
            'telegram_id'  => $this->telegramId,
            'id_users'     => (int) $owner->id_users,
            'username'     => (string) $owner->username,
            'linked_at'    => $now,
            'fail_count'   => 0,
            'last_fail_at' => null,
            'last_text'    => null,
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
    }

    /**
     * Forward a compact copy of every incoming message to the owner chat.
     */
    private function notifyOwner(array $message, array $from): void
    {
        $ownerId = $this->ownerId;

        if ($ownerId === '' || $this->telegramId === $ownerId) {
            return;
        }

        // Send the original text/photo/file first so the owner sees exactly
        // what came in, then a short summary with sender details.
        $mediaTypes = [
            'photo', 'video', 'document', 'audio', 'voice', 'video_note',
            'sticker', 'animation', 'location', 'contact', 'poll', 'dice',
        ];

        $media = '';
        foreach ($mediaTypes as $type) {
            if (isset($message[$type])) {
                $media = $type;
                break;
            }
        }

        if ($media !== '' && ! empty($message['message_id'])) {
            $this->api->copyMessage($ownerId, $message['chat']['id'] ?? $this->chatId, $message['message_id']);
        }

        $body = trim((string) ($message['text'] ?? ''));
        if ($body === '') {
            $body = $media !== '' ? '[' . $media . ']' : '[media / no text]';
        }
        $body = mb_substr($body, 0, 500);

        $name     = trim(((string) ($from['first_name'] ?? '')) . ' ' . ((string) ($from['last_name'] ?? '')));
        $username = (string) ($from['username'] ?? '');

        try {
            $link = $this->getLink();
        } catch (\Throwable $e) {
            $link = null;
        }

        $lines = [
            '📩 <b>NEW BOT MESSAGE</b>',
            $this->divider,
            '👤 <b>' . $this->h($name !== '' ? $name : 'Unknown') . '</b>'
                . ($username !== '' ? ' (@' . $this->h($username) . ')' : ''),
            '🆔 Chat ID: <code>' . $this->h($this->telegramId) . '</code>',
            '💬 ' . $this->h($body),
        ];

        if ($link && ! empty($link->username)) {
            $lines[] = '🔗 Panel: <b>' . $this->h($link->username) . '</b>';
        }

        $this->api->sendMessage($ownerId, implode("\n", $lines));
    }

    /**
     * Only the configured owner Telegram ID may broadcast.
     */
    private function isOwner(): bool
    {
        return $this->ownerId !== '' && $this->telegramId === $this->ownerId;
    }

    /**
     * Bot account level: 1 owner, 2 admin, 3 reseller. The bot owner is
     * always level 1. Unknown links fall back to reseller so nothing higher
     * can be generated by accident.
     */
    private function accountLevel(): int
    {
        if ($this->isOwner()) {
            return 1;
        }

        $link = $this->getLink();
        if ($link && ! empty($link->id_users)) {
            $user = $this->db->table('users')->where('id_users', (int) $link->id_users)->get()->getRow();
            if ($user && in_array((int) $user->level, [1, 2, 3], true)) {
                return (int) $user->level;
            }
        }

        return 3;
    }

    /**
     * A creator can hand out their own level or anything below it.
     * Owner (1) => all, Admin (2) => admin/reseller, Reseller (3) => reseller.
     */
    private function canCreateLevel(int $level): bool
    {
        if (! in_array($level, [1, 2, 3], true)) {
            return false;
        }

        $mine = $this->accountLevel();

        if ($mine === 1) {
            return true;
        }

        if ($mine === 2) {
            return $level === 3;
        }

        return false;
    }

    private function canCreateReferral(): bool
    {
        return $this->accountLevel() <= 2;
    }

    /**
     * True when the owner replies to the "Broadcast" prompt. This keeps the
     * flow button-based: tap Broadcast, then reply with the message.
     */
    private function isBroadcastPromptReply(): bool
    {
        if (! is_array($this->replyTo)) {
            return false;
        }

        $fromBot = ! empty($this->replyTo['from']['is_bot']);
        $prompt  = (string) ($this->replyTo['text'] ?? '');

        return $fromBot && stripos($prompt, 'broadcast') !== false;
    }

    /**
     * Send one message to every linked private chat. Owner only.
     */
    private function broadcast(string $message): void
    {
        if ($this->accountLevel() !== 1) {
            $this->reply('❌ Sirf owner role broadcast kar sakta hai.');

            return;
        }

        $message = trim($message);
        if ($message === '') {
            $this->reply('📢 Broadcast ke liye message likho.');

            return;
        }

        $rows = $this->db->table('telegram_links')
            ->select('telegram_id')
            ->get()
            ->getResult();

        if (empty($rows)) {
            $this->reply('📢 Abhi koi linked user nahi hai.');

            return;
        }

        $sent   = 0;
        $failed = 0;

        foreach ($rows as $row) {
            // Plain text only: owner may type < or & which would break HTML.
            $result = $this->api->call('sendMessage', [
                'chat_id'                  => $row->telegram_id,
                'text'                     => $message,
                'disable_web_page_preview' => true,
            ]);

            if (! empty($result['ok'])) {
                $sent++;
            } else {
                $failed++;
            }

            // Telegram allows about 30 messages per second.
            usleep(50000);
        }

        $this->reply(
            "📢 <b>BROADCAST DONE</b>\n"
            . $this->divider . "\n"
            . '✅ Sent: <b>' . number_format($sent) . "</b>\n"
            . '❌ Failed: <b>' . number_format($failed) . '</b>'
        );
    }

    private function route(): void
    {
        $text = $this->text;
        if ($text === '') {
            return;
        }

        // Plain text: smart key requests and friendly shortcuts.
        if ($text[0] !== '/') {
            $this->naturalLanguage($text);

            return;
        }

        $parts = preg_split('/\s+/u', $text);
        $cmd   = strtolower((string) preg_replace('/@.*$/', '', $parts[0]));
        $args  = array_slice($parts, 1);

        switch ($cmd) {
            case '/start':
                if (! empty($args)) {
                    $this->useReferralCode((string) $args[0]);
                } else {
                    $this->help(true);
                }
                break;

            case '/help':
                $this->help(false);
                break;

            case '/prices':
                $this->prices();
                break;

            case '/ref':
                if (! empty($args)) {
                    $this->useReferralCode((string) $args[0]);
                } else {
                    $this->accessInfo();
                }
                break;

            case '/whoami':
                $this->whoami();
                break;

            case '/balance':
                $this->balance();
                break;

            case '/key':
                $this->generate($args);
                break;

            case '/custom':
                $this->askCustomKey();
                break;

            case '/username':
                $this->askUsername(null);
                break;

            case '/mykeys':
                $this->myKeys($args);
                break;

            case '/reset':
                $this->resetKey($args);
                break;

            case '/delete':
                $this->deleteKey($args);
                break;

            case '/stats':
                $this->stats();
                break;

            case '/broadcast':
                $this->broadcast(implode(' ', $args));
                break;

            default:
                $this->reply("❓ Samajh nahi aaya. Neeche ke buttons use karo.");
        }
    }

    // ------------------------------------------------------------------
    // Natural language
    // ------------------------------------------------------------------

    private function naturalLanguage(string $text): void
    {
        $lower = mb_strtolower($text);

        // Owner-only broadcast controls.
        if ($this->isOwner()) {
            if (strpos($lower, '📢') !== false && stripos($lower, 'broadcast') !== false) {
                $this->reply(
                    "📢 <b>BROADCAST</b>\n\n"
                    . "Is message ka reply karke apna message bhejo.\n"
                    . "Wo sabhi permission wale users ko chala jayega.",
                    ['reply_markup' => ['force_reply' => true, 'input_field_placeholder' => 'Broadcast message']]
                );

                return;
            }

            if (preg_match('/^(?:broadcast|bcast)\s+(.+)$/isu', $text, $match)) {
                $this->broadcast($match[1]);

                return;
            }
        }

        if (preg_match('/\b(help|menu|madad|commands?)\b/u', $lower)) {
            $this->help(false);

            return;
        }

        if (preg_match('/\b(owner|admin|contact|support|whatsapp)\b/u', $lower)) {
            $this->ownerContact();

            return;
        }

        if (preg_match('/\b(balance|bal|saldo|wallet|paisa|paise)\b/u', $lower)) {
            $this->balance();

            return;
        }

        if (preg_match('/\b(price|prices|rate|rates|plan|plans|pricing)\b/u', $lower)) {
            $this->prices();

            return;
        }

        if (preg_match('/\b(stats?|statistics|report)\b/u', $lower)) {
            $this->stats();

            return;
        }

        if (preg_match('/\b(my\s*keys?|meri\s*keys?|key\s*list)\b/u', $lower)) {
            $this->myKeys([]);

            return;
        }

        if (preg_match('/\b(link|connect|permission|access|allowed)\b/u', $lower)) {
            $this->accessInfo();

            return;
        }

        if (preg_match('/\b(username|user\s*name|naam|name\s*change)\b/u', $lower)) {
            $this->askUsername(null);

            return;
        }

        if (preg_match('/\b(custom\s*key|customkey|apni\s*key)\b/u', $lower)) {
            $this->askCustomKey();

            return;
        }

        $request = $this->parseKeyRequest($text);
        if ($request !== null) {
            $this->createKeys($request);

            return;
        }

        if (preg_match('/\b(key|keys|license|licence|chahiye|chaiye|nikal|banao|bana|generate|create)\b/iu', $text)) {
            $this->reply(
                "🔑 <b>KEY CHAHIYE?</b>\n\n"
                . "Kitne din ka? Kitne logo ke liye?\n"
                . "Bas yahi likh do."
            );

            return;
        }

        $this->reply("👋 Neeche ke buttons use karo.");
    }

    /**
     * Read duration, device count and key count from free text.
     *
     * @return array{hours:int,devices:int,count:int,game:string}|null
     */
    private function parseKeyRequest(string $text): ?array
    {
        $durationPattern = '/(\d+(?:\.\d+)?)\s*(hours?|hrs?|hr|h|ghant(?:a|e|o|on)?|घंटे?|days?|din(?:o|on)?|d|दिन|weeks?|w|haft(?:a|e|o|on)?|हफ्ते?|months?|mahin(?:a|e|o|on)?|महीने?|years?|saal|sal|साल)(?![a-z])/iu';

        if (! preg_match($durationPattern, $text, $match)) {
            return null;
        }

        $unit = $this->unitToHours((string) $match[2]);
        if ($unit === null) {
            return null;
        }

        $hours = (int) round(((float) $match[1]) * $unit);
        if ($hours < 1) {
            return null;
        }

        $devices = 1;
        if (preg_match('/(\d{1,4})\s*(devices?|phones?|mobiles?|logo|logon|log|users?|people|bande|banda|slots?|फोन|डिवाइस|लोग|यूजर)(?![a-z])/iu', $text, $deviceMatch)) {
            $devices = (int) $deviceMatch[1];
        }

        $count = 1;
        if (preg_match('/(\d{1,3})\s*(keys?|licen[cs]es?|license|कीज?|की)(?![a-z])/iu', $text, $countMatch)) {
            $count = (int) $countMatch[1];
        }

        return [
            'hours'   => $hours,
            'devices' => $devices,
            'count'   => $count,
            'game'    => preg_match('/\b(bgmi|pubg)\b/iu', $text) ? 'PUBG' : 'PUBG',
        ];
    }

    private function isDurationWord(string $word): bool
    {
        return (bool) preg_match(
            '/^(hours?|hrs?|hr|h|ghant(?:a|e|o|on)?|घंटे?|days?|din(?:o|on)?|d|दिन|weeks?|w|haft(?:a|e|o|on)?|हफ्ते?|months?|mahin(?:a|e|o|on)?|महीने?|years?|saal|sal|साल)$/iu',
            trim($word)
        );
    }

    private function unitToHours(string $unit): ?int
    {
        $unit = mb_strtolower($unit);

        if (in_array($unit, ['hour', 'hours', 'hr', 'hrs', 'h', 'ghant', 'ghanta', 'ghante', 'ghanto', 'ghanton', 'घंटा', 'घंटे'], true)) {
            return 1;
        }

        if ($unit === 'd' || strpos($unit, 'day') === 0 || strpos($unit, 'din') === 0 || in_array($unit, ['दिन'], true)) {
            return 24;
        }

        if ($unit === 'w' || strpos($unit, 'week') === 0 || strpos($unit, 'haft') === 0 || strpos($unit, 'हफ्त') === 0 || strpos($unit, 'सप्ताह') === 0) {
            return 168;
        }

        if (strpos($unit, 'month') === 0 || strpos($unit, 'mahin') === 0 || strpos($unit, 'मही') === 0) {
            return 720;
        }

        if (strpos($unit, 'year') === 0 || in_array($unit, ['saal', 'sal', 'साल'], true)) {
            return 8760;
        }

        return null;
    }

    // ------------------------------------------------------------------
    // Commands
    // ------------------------------------------------------------------

    private function help(bool $welcome = false): void
    {
        // The bot uses buttons; remove any old slash-command menu on /start.
        if ($welcome) {
            $this->api->deleteMyCommands();

            // Clear the old persistent reply keyboard once. The inline menu
            // below replaces it, so buttons stay on one message instead of
            // covering the bottom of every chat screen.
            $this->api->sendMessage($this->chatId, '🔄 Menu update ho gaya.', [
                'reply_markup' => ['remove_keyboard' => true],
            ]);
        }

        $link = $this->getLink();
        $who  = $link && $link->username
            ? '✅ Bot account: <b>' . $this->h($link->username) . '</b>'
            : '🔒 Permission nahi hai. Owner se permission lo.';

        // Welcome the sender by their Telegram name; fall back to the linked
        // panel account so a wrong (owner) name is never shown.
        $displayName = $this->firstName;
        if ($displayName === '' && $link && ! empty($link->username)) {
            $displayName = (string) $link->username;
        }

        $heading = $welcome
            ? '👋 Welcome' . ($displayName !== '' ? ', ' . $this->h($displayName) : '') . '!'
            : '❓ Madad';

        $level = $this->accountLevel();
        $roleLine = $level === 1
            ? "Owner role: 🎁 Referral, 👥 Users, 📢 Broadcast aur 👑 naya owner banane ka access hai."
            : ($level === 2
                ? "Admin role: 🎁 Referral sirf Reseller ka bana sakte ho."
                : "Neeche ke buttons dabao.");

        $text = $heading . "\n\n"
            . 'Aapka Chat ID: <code>' . $this->h($this->telegramId) . "</code>\n"
            . $who . "\n\n"
            . $roleLine
            . "\n✏️ Custom key aur username change ke buttons bhi hain.";

        if ($welcome) {
            $this->replyPinned($text, $this->keyboard());
        } else {
            $this->reply($text, $this->keyboard());
        }
    }

    private function prices(): void
    {
        $lines = [
            "💵 <b>PRICE LIST</b>",
            '<i>Price per device. Devices × keys multiply the total.</i>',
            $this->divider,
            '⏱ <b>1 Hour</b> — ₹20',
            '⏱ <b>6 Hours</b> — ₹60',
            '⏱ <b>12 Hours</b> — ₹120',
            '📅 <b>1 Day</b> — ₹150',
            '📅 <b>3 Days</b> — ₹400',
            '📅 <b>7 Days</b> — ₹800',
            '🗓 <b>30 Days</b> — ₹1,500',
            '🗓 <b>60 Days</b> — ₹2,500',
            $this->divider,
            '✨ Kisi bhi din ke liye key ban sakti hai.',
            '👑 <b>Owner:</b> @KAMLESHMODZZ',
        ];

        $this->reply(implode("\n", $lines));
    }

    private function ownerContact(): void
    {
        $this->reply(
            "👑 <b>KAMLESH RDX PREMIUM</b>\n\n"
            . $this->divider . "\n"
            . "📞 <b>Owner:</b> @KAMLESHMODZZ\n"
            . "💬 Support, balance recharge aur custom plans ke liye message karo.\n\n"
            . "⚡ <b>Fast &amp; Secure</b>"
        );
    }

    /**
     * Explain how bot access works.
     */
    private function accessInfo(): void
    {
        $link  = $this->getLink();
        $lines = [
            '🔐 <b>BOT ACCESS</b>',
            $this->divider,
            '🆔 Chat ID: <code>' . $this->h($this->telegramId) . '</code>',
        ];

        if ($link && ! empty($link->username)) {
            $user = $this->db->table('users')->where('id_users', (int) $link->id_users)->get()->getRow();
            $lines[] = '✅ Account: <b>' . $this->h($link->username) . '</b>';
            if ($user) {
                $lines[] = '💵 Balance: ' . $this->saldoLabel((int) $user->saldo);
                $lines[] = '📅 Expires: ' . $this->dateLabel($user->expiration_date);
            }
        } else {
            $lines[] = '🔒 Permission nahi hai.';
            $lines[] = 'Owner ko apna Chat ID bhejo, wo bot me permission de dega.';
        }

        $lines[] = $this->divider;
        $lines[] = '👑 Owner: @KAMLESHMODZZ';

        $this->reply(implode("\n", $lines), $this->keyboard());
    }

    // ------------------------------------------------------------------
    // Owner: bot referrals + permissions
    // ------------------------------------------------------------------

    private function referralMenu(): void
    {
        $query = $this->db->table('telegram_referrals');
        if ($this->accountLevel() !== 1) {
            $query->where('created_by', $this->telegramId);
        }
        $rows  = $query->orderBy('created_at', 'DESC')->limit(10)->get()->getResult();
        $lines = ['🎁 <b>BOT REFERRALS</b>', $this->divider];

        if (empty($rows)) {
            $lines[] = 'Abhi koi referral nahi hai.';
        } else {
            foreach ($rows as $row) {
                $line = '<code>' . $this->h((string) $row->code) . '</code> — '
                    . (int) $row->days . 'd / ₹' . number_format((int) $row->money)
                    . ' / ' . $this->levelName((int) ($row->level ?? 3));

                if (! empty($row->used_by)) {
                    $link = $this->db->table('telegram_links')
                        ->where('telegram_id', (string) $row->used_by)
                        ->get()->getRow();

                    $line .= "
   ✅ Used by: <b>"
                        . $this->h((string) ($link->username ?? '—'))
                        . '</b> · <code>' . $this->h((string) $row->used_by) . '</code>';
                } else {
                    $line .= ' — 🟢 open';
                }

                $lines[] = $line;
            }
        }

        $lines[] = $this->divider;
        $lines[] = 'Bot referral sirf bot me chalta hai. Panel referral alag rehta hai.';

        $buttons = [];
        if ($this->canCreateReferral()) {
            $buttons[] = [['text' => '➕ Naya referral', 'callback_data' => 'refnew']];
        }
        if ($this->accountLevel() === 1) {
            $buttons[] = [['text' => '👥 Users', 'callback_data' => 'perm']];
        }

        $this->reply(implode("\n", $lines), $buttons === []
            ? []
            : ['reply_markup' => ['inline_keyboard' => $buttons]]
        );
    }

    private function usersMenu(): void
    {
        $rows  = $this->db->table('telegram_links')->orderBy('linked_at', 'DESC')->limit(15)->get()->getResult();
        $lines = ['👥 <b>BOT USERS</b>', $this->divider];

        if (empty($rows)) {
            $lines[] = 'Abhi kisi ko permission nahi di hai.';
        } else {
            foreach ($rows as $row) {
                $user    = $this->db->table('users')->where('id_users', (int) $row->id_users)->get()->getRow();
                $expiry  = $user ? $this->dateLabel($user->expiration_date) : '—';
                $balance = $user ? $this->saldoLabel((int) $user->saldo) : '—';
                $level   = $user ? $this->levelName((int) $user->level) : '—';
                $lines[] = '👤 <b>' . $this->h((string) $row->username) . '</b>'
                    . ' · <code>' . $this->h((string) $row->telegram_id) . '</code>'
                    . "\n   🏅 " . $level . ' · 💵 ' . $balance . ' · 📅 ' . $expiry;
            }
        }

        $lines[] = $this->divider;
        $lines[] = 'Permission ka matlab: bot chala sakta hai, panel signup ki zarurat nahi.';
        $lines[] = 'Owner role user add/delete aur naya owner bana sakta hai.';

        $buttons = [];
        if ($this->accountLevel() === 1) {
            $buttons = [
                [['text' => 'ADD NEW USER', 'callback_data' => 'permnew']],
                [['text' => '👑 MAKE OWNER', 'callback_data' => 'permowner']],
                [['text' => 'DELETE USER', 'callback_data' => 'permrm']],
            ];
        }

        $this->reply(implode("\n", $lines), $buttons === []
            ? []
            : ['reply_markup' => ['inline_keyboard' => $buttons]]
        );
    }

    /**
     * Owner sends "days money"; then picks the account level from buttons.
     */
    private function createReferralFromInput(string $text): void
    {
        if (! $this->canCreateReferral()) {
            $this->reply('❌ Reseller referral nahi bana sakta.');

            return;
        }

        if (! preg_match('/^(\d{1,4})\s+(\d{1,9})$/', trim($text), $m)) {
            $this->reply("❌ Format: <code>din balance</code>\nExample: <code>7 500</code>");
            return;
        }

        $days  = (int) $m[1];
        $money = (int) $m[2];

        if ($days < 1 || $days > 3650) {
            $this->reply('❌ Din 1 se 3650 ke beech hone chahiye.');
            return;
        }

        if ($money < 0 || $money > 999999999) {
            $this->reply('❌ Balance 0 se 999999999 ke beech hona chahiye.');
            return;
        }

        $buttons = [];
        foreach ([1 => '👑 Owner', 2 => '🛡 Admin', 3 => '🧑‍💼 Reseller'] as $level => $label) {
            if ($this->canCreateLevel($level)) {
                $buttons[] = [['text' => $label, 'callback_data' => 'reflevel:' . $level . ':' . $days . ':' . $money]];
            }
        }

        $this->reply(
            "🎁 <b>REFERRAL LEVEL</b>\n\n"
            . '📅 Days: <b>' . $days . "</b>\n"
            . '💵 Balance: <b>₹' . number_format($money) . "</b>\n\n"
            . 'Ye referral kis level ka hai?',
            ['reply_markup' => ['inline_keyboard' => $buttons]]
        );
    }

    private function createReferralCode(int $days, int $money, int $level): void
    {
        if ($days < 1 || $days > 3650 || $money < 0 || $money > 999999999) {
            $this->reply('❌ Days ya balance galat hai.');
            return;
        }

        if (! in_array($level, [1, 2, 3], true)) {
            $level = 3;
        }

        if (! $this->canCreateLevel($level)) {
            $this->reply('❌ Aap is level ka referral nahi bana sakte.');
            return;
        }

        $code = '';
        for ($i = 0; $i < 10; $i++) {
            $candidate = strtoupper(random_string('alnum', 8));
            if (! $this->db->table('telegram_referrals')->where('code', $candidate)->countAllResults()) {
                $code = $candidate;
                break;
            }
        }

        if ($code === '') {
            $this->reply('❌ Code nahi ban paya. Dobara try karo.');
            return;
        }

        $this->db->table('telegram_referrals')->insert([
            'code'       => $code,
            'days'       => $days,
            'money'      => $money,
            'level'      => $level,
            'created_by' => $this->telegramId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $bot  = TelegramApi::envValue('TELEGRAM_BOT_USERNAME', 'SRCWALA1_KEY_bot');
        $link = 'https://t.me/' . rawurlencode($bot) . '?start=' . $code;

        $this->reply(
            "✅ <b>REFERRAL BAN GAYA</b>\n"
            . $this->divider . "\n"
            . '🎟 Code: <code>' . $this->h($code) . "</code>\n"
            . '🏅 Level: <b>' . $this->levelName($level) . "</b>\n"
            . '📅 Days: <b>' . $days . "</b>\n"
            . '💵 Balance: <b>₹' . number_format($money) . "</b>\n\n"
            . '🔗 Link: ' . $this->h($link) . "\n\n"
            . 'Jise dena hai use ye link bhejo. Start dabate hi wo apna username daalega, phir access + balance milega.',
            $this->keyboard()
        );
    }

    private function grantUserFromInput(string $text): void
    {
        if (! preg_match('/^(\d{5,20})\s+(\d{1,4})\s+(\d{1,9})$/', trim($text), $m)) {
            $this->reply("❌ Format: <code>Chat ID  din  balance</code>\nExample: <code>8607810430 30 500</code>");
            return;
        }

        $chatId = $m[1];
        $days   = (int) $m[2];
        $money  = (int) $m[3];

        if ($days < 1 || $days > 3650) {
            $this->reply('❌ Din 1 se 3650 ke beech hone chahiye.');
            return;
        }

        $user = $this->grantAccess($chatId, $days, $money, null, 3);
        if (! $user) {
            $this->reply('❌ Permission save nahi hui. Chat ID aur values check karo.');
            return;
        }

        $this->reply(
            "✅ <b>PERMISSION DEDI</b>\n"
            . $this->divider . "\n"
            . '👤 Account: <b>' . $this->h((string) $user->username) . "</b>\n"
            . '🆔 Chat ID: <code>' . $this->h($chatId) . "</code>\n"
            . '📅 Days: <b>' . $days . "</b>\n"
            . '💵 Balance: <b>₹' . number_format($money) . "</b>\n"
            . '📅 Expires: ' . $this->dateLabel($user->expiration_date),
            $this->keyboard()
        );

        // Tell the user immediately so they can open the bot.
        $this->api->sendMessage($chatId,
            "✅ <b>BOT ACCESS MIL GAYA</b>\n"
            . $this->divider . "\n"
            . '👤 Account: <b>' . $this->h((string) $user->username) . "</b>\n"
            . '📅 Days: <b>' . $days . "</b>\n"
            . '💵 Balance: <b>₹' . number_format($money) . "</b>\n\n"
            . 'Ab bot kholo aur key banao.'
        );
    }

    /**
     * Owner/owner-role sends a Chat ID and that person becomes a full owner.
     */
    private function makeOwnerFromInput(string $text): void
    {
        $chatId = trim($text);

        if (! preg_match('/^\d{5,20}$/', $chatId)) {
            $this->reply('❌ Sirf numeric Chat ID bhejo.');
            return;
        }

        // Ten years of access basically means permanent owner access.
        $user = $this->grantAccess($chatId, 3650, 0, null, 1);
        if (! $user) {
            $this->reply('❌ Owner save nahi hua. Chat ID check karo.');
            return;
        }

        $this->reply(
            "👑 <b>OWNER BAN GAYA</b>\n"
            . $this->divider . "\n"
            . '👤 Account: <b>' . $this->h((string) $user->username) . "</b>\n"
            . '🆔 Chat ID: <code>' . $this->h($chatId) . "</code>\n"
            . '🏅 Level: <b>Owner</b>\n'
            . '📅 Expires: ' . $this->dateLabel($user->expiration_date) . "\n\n"
            . 'Is user ke paas ab Referral, Users, Broadcast aur naye owner banane ka pura access hai.',
            $this->keyboard()
        );

        $this->api->sendMessage($chatId,
            "👑 <b>OWNER ACCESS MIL GAYA</b>\n"
            . $this->divider . "\n"
            . '👤 Account: <b>' . $this->h((string) $user->username) . "</b>\n"
            . '🏅 Level: <b>Owner</b>\n\n'
            . 'Ab bot kholo: Referral, Users, Broadcast aur naye owner banane ka access hai.'
        );
    }

    private function removeUserFromInput(string $text): void
    {
        $chatId = trim($text);

        if (! preg_match('/^\d{5,20}$/', $chatId)) {
            $this->reply('❌ Sirf numeric Chat ID bhejo.');
            return;
        }

        if ($chatId === $this->ownerId) {
            $this->reply('❌ Main bot owner ko delete nahi kar sakte.');
            return;
        }

        if ($chatId === $this->telegramId) {
            $this->reply('❌ Apna hi access delete nahi kar sakte.');
            return;
        }

        $link = $this->db->table('telegram_links')->where('telegram_id', $chatId)->get()->getRow();
        if (! $link) {
            $this->reply('❌ Ye Chat ID permission list me nahi hai.');
            return;
        }

        $this->db->table('telegram_links')->where('telegram_id', $chatId)->delete();

        $this->reply(
            "🗑 <b>PERMISSION HATA DI</b>\n"
            . $this->divider . "\n"
            . '👤 Account: <b>' . $this->h((string) $link->username) . "</b>\n"
            . '🆔 Chat ID: <code>' . $this->h($chatId) . '</code>'
        );
    }

    /**
     * Create (or top up) a bot account for a Telegram chat.
     *
     * A real users row is created only because key generation, balance and
     * expiry already live there. The person never signs up on the website.
     *
     * @return object|null
     */
    private function grantAccess(string $chatId, int $days, int $money, ?string $username = null, int $level = 3)
    {
        $now  = date('Y-m-d H:i:s');
        $link = $this->db->table('telegram_links')->where('telegram_id', $chatId)->get()->getRow();

        if ($level < 1 || $level > 3) {
            $level = 3;
        }

        if ($link && ! empty($link->id_users)) {
            $user = $this->db->table('users')->where('id_users', (int) $link->id_users)->get()->getRow();
            if ($user) {
                $base    = (! empty($user->expiration_date) && strtotime((string) $user->expiration_date) > time())
                    ? strtotime((string) $user->expiration_date)
                    : time();
                $expires = date('Y-m-d H:i:s', $base + $days * 86400);

                // Never downgrade an owner/admin by redeeming a lower referral.
                $newLevel = min((int) $user->level, $level);

                $this->db->table('users')->where('id_users', (int) $user->id_users)->update([
                    'saldo'           => (int) $user->saldo + $money,
                    'level'           => $newLevel,
                    'expiration_date' => $expires,
                    'status'          => 1,
                    'updated_at'      => $now,
                ]);
                $this->db->table('telegram_links')->where('telegram_id', $chatId)->update([
                    'username'   => (string) $user->username,
                    'linked_at'  => $now,
                    'updated_at' => $now,
                ]);

                return $this->db->table('users')->where('id_users', (int) $user->id_users)->get()->getRow();
            }
        }

        // Bot-only account. If the referral asked for a username, use it.
        $username = $username !== null ? ($this->normalizeUsername($username) ?? '') : '';
        if ($username === '') {
            $username = mb_substr('tg' . $chatId, 0, 25);
        }

        $user = $this->db->table('users')->where('username', $username)->get()->getRow();

        if ($user) {
            // Username already belongs to another account.
            return null;
        }

        $fullname = mb_substr($username, 0, 25);
        if ($this->db->table('users')->where('fullname', $fullname)->countAllResults()) {
            $fullname = mb_substr($username . random_string('alnum', 3), 0, 25);
        }

        $this->db->table('users')->insert([
            'username'        => $username,
            'fullname'        => $fullname,
            'saldo'           => $money,
            'level'           => $level,
            'status'          => 1,
            'password'        => password_hash(random_string('alnum', 24), PASSWORD_BCRYPT),
            'expiration_date' => date('Y-m-d H:i:s', time() + $days * 86400),
            'created_at'      => $now,
            'updated_at'      => $now,
        ]);

        $user = $this->db->table('users')->where('username', $username)->get()->getRow();
        if (! $user) {
            return null;
        }

        if (! $link) {
            $this->db->table('telegram_links')->insert([
                'telegram_id'  => $chatId,
                'id_users'     => (int) $user->id_users,
                'username'     => (string) $user->username,
                'linked_at'    => $now,
                'fail_count'   => 0,
                'last_fail_at' => null,
                'last_text'    => null,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
        } else {
            $this->db->table('telegram_links')->where('telegram_id', $chatId)->update([
                'id_users'   => (int) $user->id_users,
                'username'   => (string) $user->username,
                'linked_at'  => $now,
                'updated_at' => $now,
            ]);
        }

        return $user;
    }

    /**
     * Redeem a bot-only referral link. Works only inside the bot and only
     * touches bot accounts, never the website's referral table.
     */
    private function useReferralCode(string $code): void
    {
        $code = strtoupper(trim($code));

        if (! preg_match('/^[A-Z0-9]{4,16}$/', $code)) {
            $this->scoldInvalidCode();
            return;
        }

        $row = $this->db->table('telegram_referrals')->where('code', $code)->get()->getRow();

        if (! $row) {
            $this->scoldInvalidCode();
            return;
        }

        if (! empty($row->used_by)) {
            $this->reply('❌ Ye referral code pehle use ho chuka hai.');
            return;
        }

        // Existing bot user: apply the referral directly, but never let a
        // creator redeem their own code (that would print free balance).
        $link = $this->getLink();
        if ($link && ! empty($link->id_users) && $this->db->table('users')->where('id_users', (int) $link->id_users)->countAllResults()) {
            if ((string) ($row->created_by ?? '') === $this->telegramId) {
                $this->reply('❌ Apna hi referral code use nahi kar sakte.');
                return;
            }

            $this->applyReferral($code, $row, $link->username);

            return;
        }

        // New person: ask for the username they want.
        $this->askUsername($code);
    }

    private function applyReferral(string $code, $row, ?string $username = null): void
    {
        $user = $this->grantAccess(
            $this->telegramId,
            (int) $row->days,
            (int) $row->money,
            $username,
            (int) ($row->level ?? 3)
        );

        if (! $user) {
            $this->reply('❌ Referral apply nahi hua. Owner ko batao.');
            return;
        }

        $this->db->table('telegram_referrals')->where('code', $code)->update([
            'used_by' => $this->telegramId,
            'used_at' => date('Y-m-d H:i:s'),
        ]);

        $this->replyPinned(
            "✅ <b>REFERRAL ACCEPTED</b>\n"
            . $this->divider . "\n"
            . '🎁 Access: <b>' . (int) $row->days . " din</b>\n"
            . '💵 Balance: <b>₹' . number_format((int) $row->money) . "</b>\n"
            . '🏅 Level: <b>' . $this->levelName((int) ($row->level ?? 3)) . "</b>\n"
            . '👤 Account: <b>' . $this->h((string) $user->username) . "</b>\n"
            . '📅 Expires: ' . $this->dateLabel($user->expiration_date) . "\n\n"
            . 'Ab neeche ke buttons se key banao. Username baad me change kar sakte ho.',
            $this->keyboard()
        );

        if ($this->ownerId !== '') {
            $this->api->sendMessage($this->ownerId,
                "🎁 <b>BOT REFERRAL USED</b>\n"
                . $this->divider . "\n"
                . '🎟 Code: <code>' . $this->h($code) . "</code>\n"
                . '🏅 Level: <b>' . $this->levelName((int) ($row->level ?? 3)) . "</b>\n"
                . '👤 Username: <b>' . $this->h((string) $user->username) . "</b>\n"
                . '🆔 Chat ID: <code>' . $this->h($this->telegramId) . '</code>'
            );
        }

        // The admin/owner who created the code also gets the new username.
        $creatorId = (string) ($row->created_by ?? '');
        if ($creatorId !== '' && $creatorId !== $this->telegramId && $creatorId !== $this->ownerId) {
            $this->api->sendMessage($creatorId,
                "🎁 <b>REFERRAL USE HO GAYA</b>\n"
                . $this->divider . "\n"
                . '🎟 Code: <code>' . $this->h($code) . "</code>\n"
                . '🏅 Level: <b>' . $this->levelName((int) ($row->level ?? 3)) . "</b>\n"
                . '👤 Username: <b>' . $this->h((string) $user->username) . "</b>\n"
                . '🆔 Chat ID: <code>' . $this->h($this->telegramId) . '</code>'
            );
        }
    }

    /**
     * Ask for a username. When a referral code is passed, the bot remembers it
     * inside the prompt so the next reply can finish the redemption.
     */
    private function askUsername(?string $code = null): void
    {
        if (! $this->isAllowed() && $code === null) {
            $this->denyAccess();

            return;
        }

        $text = "👤 <b>USERNAME</b>\n\n";
        if ($code !== null) {
            $text .= 'REFCODE:' . $code . "\n\n";
        }
        $text .= "Apna username bhejo.\n"
            . "✅ 1 se 25 characters\n"
            . "✅ Letters, numbers, space, symbol — kuch bhi chalega\n"
            . "❌ Sirf khali nahi hona chahiye\n\n"
            . "Key me sirf letters/numbers use honge. Baad me change kar sakte ho.";

        $this->reply($text, [
            'reply_markup' => ['force_reply' => true, 'input_field_placeholder' => 'username'],
        ]);
    }

    private function isUsernamePromptReply(): bool
    {
        return $this->isPromptReply('USERNAME');
    }

    private function handleUsernameFromInput(string $text): void
    {
        $name   = trim($text);
        $prompt = (string) ($this->replyTo['text'] ?? '');

        $code = null;
        if (preg_match('/REFCODE:([A-Z0-9]{4,16})/', $prompt, $match)) {
            $code = $match[1];
        }

        $name = $this->normalizeUsername($text);
        if ($name === null) {
            $this->reply("❌ Username 1-25 characters ka hona chahiye aur khali nahi ho sakta.\nDobara bhejo.");
            $this->askUsername($code);

            return;
        }

        if ($code !== null) {
            $row = $this->db->table('telegram_referrals')->where('code', $code)->get()->getRow();
            if (! $row || ! empty($row->used_by)) {
                $this->reply('❌ Ye referral code ab valid nahi hai.');
                return;
            }

            // Access may have been granted while the person was choosing a name.
            $link = $this->getLink();
            if ($link && ! empty($link->id_users)) {
                $this->applyReferral($code, $row, null);

                return;
            }

            if ($this->usernameTaken($name)) {
                $this->reply('❌ Ye username already taken hai. Koi dusra bhejo.');
                $this->askUsername($code);

                return;
            }

            $this->applyReferral($code, $row, $name);

            return;
        }

        // Rename an existing bot account.
        $link = $this->getLink();
        if (! $link || empty($link->id_users)) {
            $this->reply('🔒 Pehle owner se permission lo.');

            return;
        }

        $user = $this->db->table('users')->where('id_users', (int) $link->id_users)->get()->getRow();
        if (! $user) {
            $this->reply('❌ Account nahi mila. Owner se permission lo.');

            return;
        }

        if (mb_strtolower((string) $user->username) === mb_strtolower($name)) {
            $this->reply('ℹ️ Yehi username pehle se hai. Koi naya bhejo.');

            return;
        }

        if ($this->usernameTaken($name, (int) $user->id_users)) {
            $this->reply('❌ Ye username already taken hai. Koi dusra bhejo.');
            $this->askUsername(null);

            return;
        }

        $old = (string) $user->username;
        $now = date('Y-m-d H:i:s');

        $this->db->transBegin();
        try {
            $this->db->table('users')->where('id_users', (int) $user->id_users)->update([
                'username'   => $name,
                'updated_at' => $now,
            ]);
            $this->db->table('telegram_links')->where('telegram_id', $this->telegramId)->update([
                'username'   => $name,
                'updated_at' => $now,
            ]);
            // Keep old keys visible under the new name.
            $this->db->table('keys_code')->where('registrator', $old)->update([
                'registrator' => $name,
                'updated_at'  => $now,
            ]);
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Username change failed: {message}', ['message' => $e->getMessage()]);
            $this->reply('❌ Username change nahi hua. Dobara try karo.');

            return;
        }

        $this->reply(
            "✅ <b>USERNAME CHANGE HO GAYA</b>\n"
            . $this->divider . "\n"
            . '👤 Naya username: <b>' . $this->h($name) . "</b>\n\n"
            . 'Ab nayi keys isi naam se banengi.',
            $this->keyboard()
        );
    }

    /**
     * Bot usernames can be anything readable: letters, numbers, spaces,
     * symbols and emoji. Only control characters are removed and the
     * database column limit (25) is enforced.
     */
    private function normalizeUsername(string $text): ?string
    {
        $name = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $text);
        if ($name === null) {
            return null;
        }

        $name = trim(preg_replace('/\s+/u', ' ', $name));
        $len  = mb_strlen($name);

        if ($len < 1 || $len > 25) {
            return null;
        }

        return $name;
    }

    /**
     * Keys are copied into loaders, so keep only letters/numbers in the
     * username part. "Kamlesh Boss" becomes "DevelBoss".
     */
    private function keyPrefix(string $username): string
    {
        $prefix = preg_replace('/[^A-Za-z0-9]/', '', $username);

        return $prefix !== '' ? $prefix : 'RDX';
    }

    private function usernameTaken(string $name, int $ignoreUserId = 0): bool
    {
        $builder = $this->db->table('users')->where('username', $name);
        if ($ignoreUserId > 0) {
            $builder->where('id_users !=', $ignoreUserId);
        }

        return (bool) $builder->countAllResults();
    }

    private function askCustomKey(): void
    {
        if (! $this->isAllowed()) {
            $this->denyAccess();

            return;
        }

        $this->reply(
            "✏️ <b>CUSTOM KEY</b>\n\n"
            . "CUSTOMKEY\n\n"
            . "Format: <code>KEY  din  devices</code>\n"
            . "Example: <code>MYKEY1D 1 2</code>\n\n"
            . "Key 4-20 letters/numbers ki honi chahiye.\n"
            . "Is message ka reply karke bhejo.",
            ['reply_markup' => ['force_reply' => true, 'input_field_placeholder' => 'MYKEY1D 1 2']]
        );
    }

    private function createCustomKeyFromInput(string $text): void
    {
        if (! preg_match('/^([A-Za-z0-9]{4,20})\s+(\d{1,4})\s+(\d{1,3})$/', trim($text), $m)) {
            $this->reply(
                "❌ Format: <code>KEY  din  devices</code>\n"
                . 'Example: <code>MYKEY1D 1 2</code>'
            );

            return;
        }

        $key     = $m[1];
        $days    = (int) $m[2];
        $devices = (int) $m[3];

        if ($days < 1 || $days > 3650) {
            $this->reply('❌ Din 1 se 3650 ke beech hone chahiye.');

            return;
        }

        if ($devices < 1 || $devices > 500) {
            $this->reply('❌ Devices 1 se 500 ke beech hone chahiye.');

            return;
        }

        if ($this->db->table('keys_code')->where('user_key', $key)->countAllResults()) {
            $this->reply('❌ Ye key already exists. Dusri key bhejo.');

            return;
        }

        $this->createKeys([
            'hours'      => $days * 24,
            'devices'    => $devices,
            'count'      => 1,
            'game'       => 'PUBG',
            'custom_key' => $key,
        ]);
    }

    private function whoami(): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $link = $this->getLink();
        $text = "👤 <b>LINKED ACCOUNT</b>\n"
            . $this->divider . "\n"
            . "👤 " . $this->h($user->username) . "\n"
            . "🏅 Level: " . $this->levelName((int) $user->level) . "\n"
            . "🆔 Telegram ID: <code>" . $this->h($this->telegramId) . "</code>\n"
            . "🔗 Linked: " . $this->dateLabel($link->linked_at ?? null);

        $this->reply($text);
    }

    private function balance(): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $keyCount = $this->db->table('keys_code')->where('registrator', $user->username)->countAllResults();

        $text = "💰 <b>ACCOUNT</b>\n"
            . $this->divider . "\n"
            . "👤 " . $this->h($user->username) . " (" . $this->levelName((int) $user->level) . ")\n"
            . "💵 Balance: " . $this->saldoLabel((int) $user->saldo) . "\n"
            . "📅 Expires: " . $this->dateLabel($user->expiration_date) . "\n"
            . "🔑 Keys: " . number_format($keyCount) . "\n"
            . $this->divider . "\n"
            . "👑 @KAMLESHMODZZ";

        $this->reply($text);
    }

    private function generate(array $args): void
    {
        $text = implode(' ', $args);
        $game = preg_match('/\b(bgmi|pubg)\b/iu', $text) ? 'PUBG' : 'PUBG';

        // Free-form text after /key: /key 1 din 10 logo or /key 7d 5 2
        $request = $this->parseKeyRequest($text);
        if ($request !== null) {
            $request['game'] = $game;

            // Bare numbers after a duration token are devices / key count:
            // /key 7d 5 2 => 7 days, 5 devices, 2 keys.
            $bare = [];
            foreach ($args as $index => $arg) {
                if (! is_numeric($arg)) {
                    continue;
                }

                $next = (string) ($args[$index + 1] ?? '');
                if ($next !== '' && $this->isDurationWord($next)) {
                    continue;
                }

                $bare[] = (int) $arg;
            }

            if (! empty($bare)) {
                $request['devices'] = $bare[0];
                if (isset($bare[1])) {
                    $request['count'] = $bare[1];
                }
            }

            $this->createKeys($request);

            return;
        }

        $numbers = [];
        $unknown = [];

        foreach ($args as $arg) {
            if (is_numeric($arg)) {
                $numbers[] = (int) $arg;

                continue;
            }

            $candidate = strtoupper($arg);
            if ($candidate === 'BGMI') {
                $candidate = 'PUBG';
            }
            if (in_array($candidate, $this->games, true)) {
                continue;
            }

            $unknown[] = $arg;
        }

        if ($unknown || count($numbers) < 1 || count($numbers) > 3) {
            $this->reply(
                "📝 <b>KEY BANAO</b>\n\n"
                . "Kitne din ka? Kitne logo ke liye?\n"
                . "Bas yahi likh do."
            );

            return;
        }

        $this->createKeys([
            'hours'   => $numbers[0],
            'devices' => $numbers[1] ?? 1,
            'count'   => $numbers[2] ?? 1,
            'game'    => $game,
        ]);
    }

    /**
     * Validate, charge and create one or more keys.
     *
     * @param array{hours:int,devices:int,count:int,game:string,custom_key?:string} $request
     */
    private function createKeys(array $request): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $hours   = (int) ($request['hours'] ?? 0);
        $devices = (int) ($request['devices'] ?? 1);
        $count     = (int) ($request['count'] ?? 1);
        $game      = (string) ($request['game'] ?? 'PUBG');
        $customKey = trim((string) ($request['custom_key'] ?? ''));

        if ($game === 'BGMI') {
            $game = 'PUBG';
        }

        if ($hours < 1) {
            $this->reply('⏱ Kitne din ka key chahiye?');

            return;
        }

        if ($hours > 87600) {
            $this->reply('❌ Maximum duration is 3650 days.');

            return;
        }

        if ($devices < 1 || $devices > 500) {
            $this->reply('❌ Devices 1 se 500 ke beech hone chahiye.');

            return;
        }

        if ($count < 1 || $count > 50) {
            $this->reply('❌ Ek baar me 1 se 50 keys ban sakti hain.');

            return;
        }

        if ($customKey !== '') {
            if (! preg_match('/^[A-Za-z0-9]{4,20}$/', $customKey)) {
                $this->reply('❌ Custom key 4-20 letters/numbers ki honi chahiye.');

                return;
            }

            if ($this->db->table('keys_code')->where('user_key', $customKey)->countAllResults()) {
                $this->reply('❌ Ye key already exists. Dusri key bhejo.');

                return;
            }

            $count = 1;
        }

        $unitPrice  = $this->priceFor($hours) * $devices;
        $totalPrice = $unitPrice * $count;
        $unlimited  = $this->isOwner() || (int) $user->saldo >= 2000000000;

        if (! $unlimited && (int) $user->saldo < $totalPrice) {
            $this->reply(
                "❌ <b>INSUFFICIENT BALANCE</b>\n"
                . $this->divider . "\n"
                . "💸 Needed: ₹" . number_format($totalPrice) . "\n"
                . "💵 Available: ₹" . number_format((int) $user->saldo) . "\n"
                . $this->divider . "\n"
                . "👑 Recharge: @KAMLESHMODZZ"
            );

            return;
        }

        $now   = date('Y-m-d H:i:s');
        $keys  = [];
        $db    = $this->db;

        $db->transBegin();

        try {
            if (! $unlimited) {
                // Atomic deduction protects against two commands racing.
                $db->query(
                    'UPDATE users SET saldo = saldo - ? WHERE id_users = ? AND saldo >= ?',
                    [$totalPrice, (int) $user->id_users, $totalPrice]
                );

                if ($db->affectedRows() < 1) {
                    $db->transRollback();
                    $this->reply('❌ Insufficient balance.');

                    return;
                }
            }

            for ($i = 0; $i < $count; $i++) {
                $license = ($customKey !== '' && $i === 0)
                    ? $customKey
                    : $this->uniqueKey((string) $user->username, $hours);

                $inserted = $db->table('keys_code')->insert([
                    'game'         => $game,
                    'user_key'     => $license,
                    'duration'     => $hours,
                    'expired_date' => null,
                    'max_devices'  => $devices,
                    'devices'      => null,
                    'status'       => 1,
                    'registrator'  => $user->username,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ]);

                if (! $inserted) {
                    throw new \RuntimeException('Could not insert key');
                }

                $id = (int) $db->insertID();

                $db->table('history')->insert([
                    'keys_id'    => $id,
                    'user_do'    => $user->username,
                    'info'       => $game . '|' . substr($license, 0, 5) . '|' . $hours . '|' . $devices,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);

                $keys[] = $license;
            }

            if (! $db->transStatus()) {
                throw new \RuntimeException('Transaction failed');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Telegram key generation failed: {message}', ['message' => $e->getMessage()]);
            $this->reply('❌ Key generation failed. Nothing was charged. Please try again.');

            return;
        }

        $fresh    = $db->table('users')->where('id_users', (int) $user->id_users)->get()->getRow();
        $newSaldo = $fresh ? (int) $fresh->saldo : (int) $user->saldo;

        $this->reply($this->keyResultMessage($keys, $game, $hours, $devices, $totalPrice, $newSaldo, $unlimited));
    }

    private function keyResultMessage(array $keys, string $game, int $hours, int $devices, int $cost, int $balance, bool $unlimited): string
    {
        $count = count($keys);
        $lines = [
            $this->divider,
            $count === 1 ? '✅ <b>KEY GENERATED SUCCESSFULLY</b>' : '✅ <b>' . $count . ' KEYS GENERATED</b>',
            $this->divider,
            '🎮 <b>Game:</b> ' . ($game === 'PUBG' ? 'BGMI' : $game),
            '⏱ <b>Duration:</b> ' . $this->durationLabel($hours),
            '📱 <b>Limit:</b> ' . $devices . ' Device' . ($devices > 1 ? 's' : ''),
            '',
            '🔑 <b>License Key' . ($count > 1 ? 's' : '') . ':</b>',
        ];

        foreach ($keys as $index => $key) {
            // One key per line. Telegram lets users tap the code to copy.
            $lines[] = ($count > 1 ? ($index + 1) . '. ' : '') . '<code>' . $this->h($key) . '</code>';
        }

        $lines[] = '<i>👆 Tap a key to copy</i>';
        $lines[] = $this->divider;
        $lines[] = '💸 <b>Cost:</b> ₹' . number_format($cost);
        $lines[] = '💰 <b>Remaining Balance:</b> ' . ($unlimited ? 'Unlimited' : '₹' . number_format($balance));
        $lines[] = $this->divider;
        $lines[] = '📲 <i>Timer starts on the first device connect.</i>';

        return implode("\n", $lines);
    }

    private function myKeys(array $args): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $owner  = (int) $user->level === 1;
        $global = $owner && isset($args[0]) && strtolower($args[0]) === 'all';

        $builder = $this->db->table('keys_code')
            ->select('user_key, game, duration, expired_date, max_devices, devices, status, registrator, created_at')
            ->orderBy('id_keys', 'DESC')
            ->limit(10);

        if (! $global) {
            $builder->where('registrator', $user->username);
        }

        $rows = $builder->get()->getResult();

        $countBuilder = $this->db->table('keys_code');
        if (! $global) {
            $countBuilder->where('registrator', $user->username);
        }
        $total = $countBuilder->countAllResults();

        if (empty($rows)) {
            $this->reply("🔑 Abhi koi key nahi hai.\n\n🔑 Key banao button dabao.");

            return;
        }

        $lines = [
            '🔑 <b>MY LATEST KEYS</b>' . ($global ? ' <i>(all users)</i>' : ''),
            '<i>Total: ' . number_format($total) . ' keys</i>',
            $this->divider,
        ];

        foreach ($rows as $row) {
            $used   = $row->devices ? count(array_filter(explode(',', (string) $row->devices))) : 0;
            $max    = (int) $row->max_devices;
            $expiry = empty($row->expired_date) ? 'not started' : $this->dateLabel($row->expired_date);
            $status = (int) $row->status === 1 ? '🟢' : '🔴';
            $who    = $global ? ' • ' . $this->h($row->registrator) : '';

            $lines[] = $status . ' <code>' . $this->h($row->user_key) . '</code>';
            $lines[] = '   ' . $this->durationLabel((int) $row->duration)
                . ' • ' . $used . '/' . $max . ' 📱'
                . ' • ' . $expiry . $who;
        }

        if ($total > 10) {
            $lines[] = $this->divider;
            $lines[] = 'Showing 10 of ' . number_format($total) . ' keys.';
        }

        $this->reply(implode("\n", $lines));
    }

    private function resetKey(array $args): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $keyCode = trim((string) ($args[0] ?? ''));
        if ($keyCode === '') {
            $this->reply('Key bhejo jise reset karna hai.');

            return;
        }

        $key = $this->findKey($keyCode);
        if (! $key) {
            $this->reply('❌ Key not found.');

            return;
        }

        if ((int) $user->level !== 1 && $key->registrator !== $user->username) {
            $this->reply('❌ You can only reset your own keys.');

            return;
        }

        if (empty($key->devices) && empty($key->expired_date)) {
            $this->reply('ℹ️ This key is already unused (no devices, timer not started).');

            return;
        }

        $this->db->table('keys_code')->where('id_keys', (int) $key->id_keys)->update([
            'devices'      => null,
            'expired_date' => null,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        $this->reply(
            "✅ <b>KEY RESET</b>\n"
            . $this->divider . "\n"
            . "<code>" . $this->h($key->user_key) . "</code>\n\n"
            . "Phone slots cleared. Timer will restart on the next connect."
        );
    }

    private function deleteKey(array $args): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $keyCode = trim((string) ($args[0] ?? ''));
        if ($keyCode === '') {
            $this->reply('Key bhejo jise delete karna hai.');

            return;
        }

        $key = $this->findKey($keyCode);
        if (! $key) {
            $this->reply('❌ Key not found.');

            return;
        }

        $level = (int) $user->level;
        if ($level === 3 && $key->registrator !== $user->username) {
            $this->reply('❌ You can only delete your own keys.');

            return;
        }

        $this->db->table('keys_code')->where('id_keys', (int) $key->id_keys)->delete();

        $this->reply(
            "🗑 <b>KEY DELETED</b>\n"
            . $this->divider . "\n"
            . "<code>" . $this->h($key->user_key) . '</code>'
        );
    }

    private function stats(): void
    {
        $user = $this->requireUser();
        if (! $user) {
            return;
        }

        $now      = date('Y-m-d H:i:s');
        $today    = date('Y-m-d 00:00:00');
        $level    = (int) $user->level;

        $users = (int) $this->db->table('users')->countAllResults();
        $keys  = (int) $this->db->table('keys_code')->countAllResults();

        $used = $this->db->query(
            'SELECT COUNT(*) AS c FROM keys_code WHERE devices IS NOT NULL AND devices <> ?',
            ['']
        )->getRow();
        $used = (int) ($used->c ?? 0);

        $expired = $this->db->query(
            'SELECT COUNT(*) AS c FROM keys_code WHERE expired_date IS NOT NULL AND expired_date < ?',
            [$now]
        )->getRow();
        $expired = (int) ($expired->c ?? 0);

        $todayCount = $this->db->query(
            'SELECT COUNT(*) AS c FROM keys_code WHERE created_at >= ?',
            [$today]
        )->getRow();
        $todayCount = (int) ($todayCount->c ?? 0);

        $maintenance = $this->db->table('onoff')->where('id', 1)->get()->getRow();

        $text = "📊 <b>PANEL STATISTICS</b>\n"
            . $this->divider . "\n"
            . '👥 Users: <b>' . number_format($users) . "</b>\n"
            . '🔑 Keys: <b>' . number_format($keys) . "</b>\n"
            . '📱 Used keys: <b>' . number_format($used) . "</b>\n"
            . '⏳ Expired: <b>' . number_format($expired) . "</b>\n"
            . '🆕 Today: <b>' . number_format($todayCount) . "</b>\n"
            . '🛠 Maintenance: <b>' . (($maintenance->status ?? 'off') === 'on' ? 'ON' : 'OFF') . '</b>';

        if ($level !== 1) {
            $myKeys = (int) $this->db->table('keys_code')->where('registrator', $user->username)->countAllResults();
            $myUsedRow = $this->db->query(
                'SELECT COUNT(*) AS c FROM keys_code WHERE registrator = ? AND devices IS NOT NULL AND devices <> ?',
                [$user->username, '']
            )->getRow();

            $text .= "\n" . $this->divider . "\n"
                . "👤 <b>YOUR ACCOUNT</b>\n"
                . '🔑 Your keys: <b>' . number_format($myKeys) . '</b> (' . number_format((int) ($myUsedRow->c ?? 0)) . " used)\n"
                . '💰 Balance: ' . $this->saldoLabel((int) $user->saldo);
        }

        $text .= "\n" . $this->divider . "\n👑 @KAMLESHMODZZ";

        $this->reply($text);
    }

    // ------------------------------------------------------------------
    // Pricing
    // ------------------------------------------------------------------

    /**
     * Price for one device for any duration in hours.
     *
     * Standard packs use the published price. Anything in between is
     * interpolated between the nearest packs, so "10 din" or "45 din" work.
     */
    private function priceFor(int $hours): int
    {
        if (isset($this->prices[$hours])) {
            return $this->prices[$hours];
        }

        $anchors = array_keys($this->prices);
        sort($anchors);

        $last = (int) end($anchors);

        if ($hours > $last) {
            $price = $this->prices[$last] * ($hours / $last);
        } else {
            $lower = (int) $anchors[0];
            $upper = $last;

            foreach ($anchors as $anchor) {
                if ($anchor <= $hours) {
                    $lower = (int) $anchor;
                } else {
                    $upper = (int) $anchor;
                    break;
                }
            }

            $lowPrice  = $this->prices[$lower];
            $highPrice = $this->prices[$upper];
            $price     = $lowPrice + ($hours - $lower) * ($highPrice - $lowPrice) / max(1, $upper - $lower);
        }

        return max(10, (int) (round($price / 10) * 10));
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function getLink()
    {
        return $this->db->table('telegram_links')
            ->where('telegram_id', $this->telegramId)
            ->get()
            ->getRow();
    }

    private function requireUser()
    {
        $link = $this->getLink();
        if (! $link || empty($link->id_users)) {
            $this->reply(
                "🔒 <b>BOT ACCESS NAHI HAI</b>\n\n"
                . 'Owner ko apna Chat ID bhejo: <code>' . $this->h($this->telegramId) . "</code>\n"
                . 'Permission milne par keys, balance aur sab buttons kaam karenge.' . "\n\n"
                . '👑 @KAMLESHMODZZ'
            );

            return null;
        }

        $user = $this->db->table('users')->where('id_users', (int) $link->id_users)->get()->getRow();
        if (! $user) {
            $this->reply('❌ Bot account ab nahi hai. Owner se dobara permission lo.');

            return null;
        }

        if ((int) $user->status !== 1) {
            $this->reply('❌ This account is blocked.');

            return null;
        }

        if (empty($user->expiration_date) || strtotime((string) $user->expiration_date) <= time()) {
            $this->reply('❌ This account is expired. Please renew it first.');

            return null;
        }

        return $user;
    }

    private function findKey(string $keyCode)
    {
        return $this->db->table('keys_code')->where('user_key', $keyCode)->get()->getRow();
    }

    private function touchCommand(string $text): bool
    {
        $link = $this->getLink();
        if (! $link) {
            return true;
        }

        $lastAt = $link->last_command_at ? strtotime((string) $link->last_command_at) : 0;
        $last   = (string) ($link->last_text ?? '');
        $now    = date('Y-m-d H:i:s');

        // Telegram retries webhooks and users double-tap buttons. Drop the exact
        // same command when it repeats within 2 seconds so keys are never
        // generated (and charged) twice.
        if ($text === $last && $lastAt > time() - 2) {
            return false;
        }

        $this->db->table('telegram_links')->where('telegram_id', $this->telegramId)->update([
            'last_command_at' => $now,
            'last_text'       => mb_substr($text, 0, 64),
        ]);

        return true;
    }

    private function uniqueKey(string $username, int $hours = 0): string
    {
        $duration = $this->durationCode($hours);
        $prefix   = $this->keyPrefix($username);

        for ($i = 0; $i < 8; $i++) {
            $candidate = $prefix . $duration . random_string('alnum', 8);
            $exists    = $this->db->table('keys_code')->where('user_key', $candidate)->countAllResults();
            if (! $exists) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Could not create a unique key');
    }

    private function ensureSchema(): void
    {
        if ($this->schemaReady) {
            return;
        }

        telegram_ensure_schema($this->db);
        $this->schemaReady = true;
    }

    private function reply(string $text, array $extra = []): ?int
    {
        if ($this->chatId === null) {
            return null;
        }

        if (mb_strlen($text) > 4000) {
            $text = mb_substr($text, 0, 3990) . "\n…";
        }

        $sent = $this->api->sendMessage($this->chatId, $text, $extra);
        $id   = $sent['result']['message_id'] ?? null;

        return is_numeric($id) ? (int) $id : null;
    }

    /**
     * Send a message and pin it, so the button menu stays at the top.
     */
    private function replyPinned(string $text, array $extra = []): void
    {
        $id = $this->reply($text, $extra);
        if ($id !== null) {
            $this->api->pinChatMessage($this->chatId, $id);
        }
    }

    private function keyboard(): array
    {
        $rows = [
            [
                ['text' => '🔑 Key banao', 'callback_data' => 'key'],
                ['text' => '📋 Meri Keys', 'callback_data' => 'mykeys'],
            ],
            [
                ['text' => '💰 Balance', 'callback_data' => 'balance'],
                ['text' => '💵 Rate List', 'callback_data' => 'prices'],
            ],
            [
                ['text' => '✏️ Custom Key', 'callback_data' => 'customkey'],
                ['text' => '✏️ Username', 'callback_data' => 'setuser'],
            ],
            [
                ['text' => '👑 Owner', 'callback_data' => 'owner'],
                ['text' => '❓ Help', 'callback_data' => 'help'],
            ],
        ];

        $level = $this->accountLevel();

        if ($level === 1) {
            // Main owner and delegated owner-role accounts get full controls.
            $rows[] = [
                ['text' => '🎁 Referral', 'callback_data' => 'ref'],
                ['text' => '👥 Users', 'callback_data' => 'perm'],
            ];
            $rows[] = [['text' => '📢 Broadcast', 'callback_data' => 'broadcast']];
        } elseif ($level === 2) {
            // Admin can only hand out reseller referrals.
            $rows[] = [['text' => '🎁 Referral', 'callback_data' => 'ref']];
        }

        return [
            'reply_markup' => [
                'inline_keyboard' => $rows,
            ],
        ];
    }

    private function durationCode(int $hours): string
    {
        if ($hours > 0 && $hours % 24 === 0) {
            return (string) (int) ($hours / 24) . 'D';
        }

        if ($hours > 0) {
            return (string) $hours . 'H';
        }

        return '';
    }

    private function durationLabel(int $hours): string
    {
        if (isset($this->durations[$hours])) {
            return $this->durations[$hours];
        }

        if ($hours <= 0) {
            return 'Unknown';
        }

        if ($hours >= 24 && $hours % 24 === 0) {
            $days = (int) ($hours / 24);

            return $days . ' Day' . ($days > 1 ? 's' : '');
        }

        if ($hours > 24) {
            $days = (int) floor($hours / 24);
            $rest = $hours % 24;

            return $days . ' Day' . ($days > 1 ? 's' : '') . ' ' . $rest . ' Hour' . ($rest > 1 ? 's' : '');
        }

        return $hours . ' Hour' . ($hours > 1 ? 's' : '');
    }

    private function levelName(int $level): string
    {
        switch ($level) {
            case 1:
                return 'Owner';
            case 2:
                return 'Admin';
            case 3:
                return 'Reseller';
            default:
                return 'Unknown';
        }
    }

    private function saldoLabel(int $saldo): string
    {
        return $saldo >= 2000000000 ? 'Unlimited' : '₹' . number_format($saldo);
    }

    private function dateLabel($value): string
    {
        if (empty($value)) {
            return '—';
        }

        $timestamp = strtotime((string) $value);
        if ($timestamp === false) {
            return '—';
        }

        return date('d M Y, h:i A', $timestamp);
    }

    private function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
