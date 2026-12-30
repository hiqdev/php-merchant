<?php
/**
 * Generalization over Omnipay and Payum
 *
 * @link      https://github.com/hiqdev/php-merchant
 * @package   php-merchant
 * @license   BSD-3-Clause
 * @copyright Copyright (c) 2015-2026, HiQDev (http://hiqdev.com/)
 */

namespace hiqdev\php\merchant\tests\unit\merchants;

use hiqdev\php\merchant\credentials\Credentials;
use hiqdev\php\merchant\factories\OmnipayFactory;
use hiqdev\php\merchant\merchants\epayservice\EPayServiceMerchant;
use hiqdev\php\merchant\merchants\freekassa\FreeKassaMerchant;
use hiqdev\php\merchant\merchants\HostedPaymentPageMerchantInterface;
use hiqdev\php\merchant\merchants\ikajo\IkajoMerchant;
use hiqdev\php\merchant\merchants\interkassa\InterKassaMerchant;
use hiqdev\php\merchant\merchants\robokassa\RoboKassaMerchant;
use hiqdev\php\merchant\merchants\webmoney\WebmoneyMerchant;
use hiqdev\php\merchant\merchants\yandex\YandexP2pMerchant;
use Money\Currencies\ISOCurrencies;
use Money\Formatter\DecimalMoneyFormatter;
use Money\Parser\DecimalMoneyParser;
use Omnipay\Common\Exception\InvalidResponseException;
use PHPUnit\Framework\TestCase;

class NotificationCredentialsTest extends TestCase
{
    private const PURSE = 'Z202718489231';
    private const SELLER_KEY = 'seller-key';
    private const FOREIGN_KEY = 'foreign-key';

    protected function tearDown(): void
    {
        $_POST = [];

        parent::tearDown();
    }

    /**
     * @dataProvider provideKeyFields
     */
    public function testNotificationCannotBringItsOwnKey(string $merchantClass, string $keyField): void
    {
        $notification = $this->buildNotification($merchantClass, self::FOREIGN_KEY);
        $notification[$keyField] = self::FOREIGN_KEY;

        $this->expectException(InvalidResponseException::class);

        $this->receive($merchantClass, $notification);
    }

    public static function provideKeyFields(): iterable
    {
        yield 'WebMoney' => [WebmoneyMerchant::class, 'secretKey'];
        yield 'WebMoney, snake case' => [WebmoneyMerchant::class, 'secret_key'];
        yield 'Interkassa' => [InterKassaMerchant::class, 'signKey'];
        yield 'ePayService' => [EPayServiceMerchant::class, 'secret'];
        yield 'FreeKassa' => [FreeKassaMerchant::class, 'secretKey2'];
        yield 'RoboKassa' => [RoboKassaMerchant::class, 'secretKey2'];
        yield 'Yandex.Money' => [YandexP2pMerchant::class, 'password'];
        yield 'Yandex.Money, alias' => [YandexP2pMerchant::class, 'secret'];
        yield 'Ikajo' => [IkajoMerchant::class, 'secret'];
    }

    /**
     * @dataProvider provideMerchants
     */
    public function testGenuineNotificationIsAccepted(string $merchantClass): void
    {
        $notification = $this->buildNotification($merchantClass, self::SELLER_KEY);

        $response = $this->receive($merchantClass, $notification);

        $this->assertTrue($response->getIsSuccessful());
        $this->assertSame('1050', $response->getAmount()->getAmount());
    }

    public static function provideMerchants(): iterable
    {
        yield 'WebMoney' => [WebmoneyMerchant::class];
        yield 'Interkassa' => [InterKassaMerchant::class];
        yield 'ePayService' => [EPayServiceMerchant::class];
        yield 'FreeKassa' => [FreeKassaMerchant::class];
        yield 'RoboKassa' => [RoboKassaMerchant::class];
        yield 'Yandex.Money' => [YandexP2pMerchant::class];
        yield 'Ikajo' => [IkajoMerchant::class];
    }

    private function receive(string $merchantClass, array $notification)
    {
        $_POST = $notification;

        return $this->buildMerchant($merchantClass)->completePurchase($notification);
    }

    private function buildMerchant(string $merchantClass): HostedPaymentPageMerchantInterface
    {
        $currencies = new ISOCurrencies();
        $credentials = (new Credentials())
            ->setPurse(self::PURSE)
            ->setKey1(self::SELLER_KEY)
            ->setKey2(self::SELLER_KEY)
            ->setTestMode(false);

        return new $merchantClass(
            $credentials,
            new OmnipayFactory(),
            new DecimalMoneyFormatter($currencies),
            new DecimalMoneyParser($currencies)
        );
    }

    private function buildNotification(string $merchantClass, string $key): array
    {
        switch ($merchantClass) {
            case WebmoneyMerchant::class:
                return $this->buildWebmoneyNotification($key);
            case InterKassaMerchant::class:
                return $this->buildInterkassaNotification($key);
            case EPayServiceMerchant::class:
                return $this->buildEPayServiceNotification($key);
            case FreeKassaMerchant::class:
                return $this->buildFreeKassaNotification($key);
            case RoboKassaMerchant::class:
                return $this->buildRoboKassaNotification($key);
            case YandexP2pMerchant::class:
                return $this->buildYandexNotification($key);
            case IkajoMerchant::class:
                return $this->buildIkajoNotification($key);
        }

        throw new \LogicException("No notification for $merchantClass");
    }

    private function buildWebmoneyNotification(string $key): array
    {
        return [
            'LMI_PAYEE_PURSE' => self::PURSE,
            'LMI_PAYMENT_AMOUNT' => '10.50',
            'LMI_PAYMENT_NO' => '123',
            'LMI_MODE' => '0',
            'LMI_SYS_INVS_NO' => '1',
            'LMI_SYS_TRANS_NO' => '2',
            'LMI_SYS_TRANS_DATE' => '20261230 10:40:17',
            'LMI_PAYER_PURSE' => 'Z954135551122',
            'LMI_PAYER_WM' => '639253354549',
            'LMI_HASH' => strtoupper(hash(
                'sha256',
                self::PURSE . '10.50' . '123' . '0' . '1' . '2' . '20261230 10:40:17'
                . $key . 'Z954135551122' . '639253354549'
            )),
        ];
    }

    private function buildInterkassaNotification(string $key): array
    {
        $notification = [
            'ik_am' => '10.50',
            'ik_co_id' => self::PURSE,
            'ik_cur' => 'USD',
            'ik_inv_id' => '2',
            'ik_inv_prc' => '2026-12-30 11:07:12',
            'ik_inv_st' => 'success',
            'ik_pm_no' => '123',
            'ik_pw_via' => 'visa',
        ];
        $notification['ik_sign'] = base64_encode(md5(implode(':', $notification) . ':' . $key, true));

        return $notification;
    }

    private function buildEPayServiceNotification(string $key): array
    {
        return [
            'EPS_TRID' => '2',
            'EPS_ACCNUM' => 'payer',
            'EPS_AMOUNT' => '10.50',
            'EPS_CURRENCY' => 'USD',
            'EPS_RESULT' => 'done',
            'EPS_GUID' => 'guid',
            'MERCHANT_ORDER_ID' => '123',
            'check_key' => md5('10.50' . 'guid' . $key),
        ];
    }

    private function buildFreeKassaNotification(string $key): array
    {
        return [
            'MERCHANT_ID' => self::PURSE,
            'AMOUNT' => '10.50',
            'MERCHANT_ORDER_ID' => '123',
            'P_EMAIL' => 'payer@example.com',
            'CUR_ID' => '116',
            'intid' => '2',
            'us_currency' => 'USD',
            'us_time' => '2026-12-30 10:40:17',
            'SIGN' => md5(implode(':', [self::PURSE, '10.50', $key, '123'])),
        ];
    }

    private function buildRoboKassaNotification(string $key): array
    {
        return [
            'OutSum' => '10.50',
            'InvId' => '2',
            'PaymentMethod' => 'BankCard',
            'Shp_Client' => 'payer',
            'Shp_TransactionId' => '123',
            'SignatureValue' => md5(implode(':', [
                '10.50', '2', $key, 'Shp_Client=payer', 'Shp_TransactionId=123',
            ])),
        ];
    }

    private function buildYandexNotification(string $key): array
    {
        return [
            'notification_type' => 'p2p-incoming',
            'operation_id' => '2',
            'amount' => '10.00',
            'withdraw_amount' => '10.50',
            'currency' => '643',
            'datetime' => '2026-12-30T10:40:17Z',
            'sender' => '410013314711147',
            'codepro' => 'false',
            'unaccepted' => 'false',
            'label' => '123',
            'sha1_hash' => sha1(implode('&', [
                'p2p-incoming', '2', '10.00', '643', '2026-12-30T10:40:17Z', '410013314711147', 'false', $key, '123',
            ])),
        ];
    }

    private function buildIkajoNotification(string $key): array
    {
        return [
            'id' => '2',
            'order' => '123',
            'status' => 'SALE',
            'card' => '123456****1234',
            'date' => '2026-12-30 10:40:17',
            'name' => 'John Doe',
            'email' => 'payer@example.com',
            'amount' => '10.50',
            'currency' => 'USD',
            'sign' => md5(strtoupper(strrev('payer@example.com') . $key . '123' . strrev('1234561234'))),
        ];
    }
}
