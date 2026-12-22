<?php

namespace MageSuite\OrderExport\Test\Unit\Service\Writer;

class CsvTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var \MageSuite\OrderExport\Service\Writer\WriterInterface
     */
    protected $writer;

    public function setUp(): void
    {
        $this->writer = new \MageSuite\OrderExport\Service\Writer\Csv();
    }

    public function testItWritesToFileProperly()
    {
        $expectedResult = file_get_contents(__DIR__ . '/assets/expected_write_result.csv');
        $orderData = $this->getOrderData();

        $this->writer->openFile(__DIR__ . '/write_test.csv');
        $this->writer->write($orderData);
        $this->writer->closeFile();

        $writeResult = file_get_contents(__DIR__ . '/write_test.csv');

        $this->assertEquals($expectedResult, $writeResult);
    }

    public function testHeadersMatchRowKeysAndTelephoneValues()
    {
        $orders = $this->getOrderData();
        $orders[0]['order']['billing']['telephone'] = '0611223344';
        $orders[0]['order']['shipping']['telephone'] = '0699887766';

        $this->writer->openFile(__DIR__ . '/write_test.csv');
        $this->writer->write($orders);
        $this->writer->closeFile();

        $stream = fopen(__DIR__ . '/write_test.csv', 'r');
        try {
            $headers = fgetcsv($stream, 0, ',', '"', '\\');
            $this->assertSame($this->writer->getColumns(), $headers);
            $this->assertSame(
                array_keys($this->writer->getLine($orders[0], $orders[0]['items'][0])),
                $headers
            );
            $this->assertCount(31, $headers);

            foreach ($orders[0]['items'] as $item) {
                $row = fgetcsv($stream, 0, ',', '"', '\\');
                $this->assertCount(31, $row);
                $this->assertSame(
                    array_map('strval', array_values($this->writer->getLine($orders[0], $item))),
                    $row
                );
                $values = array_combine($headers, $row);
                $this->assertSame('0611223344', $values['BillingTelephone']);
                $this->assertSame('0699887766', $values['ShippingTelephone']);
            }
            $this->assertFalse(fgetcsv($stream, 0, ',', '"', '\\'));
        } finally {
            fclose($stream);
        }
    }

    public function tearDown(): void
    {
        if (!file_exists(__DIR__ . '/write_test.csv')) {
            return;
        }

        unlink(__DIR__ . '/write_test.csv');
    }

    protected function getOrderData()
    {
        $data = [
            'increment_id' => '1',
            'order' => [
                'increment_id' => '1',
                'payment_method' => 'checkmo',
                'created_at' => '2020-12-12 12:12:12',
                'customer_id' => '1',
                'shipping_method' => 'Flatrate',
                'shipping_amount' => 5,
                'billing' => [
                    'prefix' => 'Sir',
                    'name' => 'firstname lastname',
                    'first_name' => 'firstname',
                    'last_name' => 'lastname',
                    'email' => 'customer@null.com',
                    'company' => null,
                    'street' => 'street 1',
                    'city' => 'city',
                    'postcode' => '11111',
                    'region' => 'CA',
                    'country' => 'US',
                    'telephone' => '123456789'
                ],
                'shipping' => [
                    'prefix' => 'Sir',
                    'name' => 'firstname lastname',
                    'first_name' => 'firstname',
                    'last_name' => 'lastname',
                    'email' => 'customer@null.com',
                    'company' => null,
                    'street' => 'street 1',
                    'city' => 'city',
                    'postcode' => '11111',
                    'region' => 'CA',
                    'country' => 'US',
                    'telephone' => '123456789'
                ]
            ],
            'items' => [
                [
                    'product_id' => 1,
                    'sku' => 'sku1',
                    'name' => 'Product Name 1',
                    'qty_ordered' => 10,
                    'price_incl_tax' => 9.99
                ],
                [
                    'product_id' => 2,
                    'sku' => 'sku2',
                    'name' => 'Product Name 2',
                    'qty_ordered' => 5,
                    'price_incl_tax' => 5.45
                ]
            ]
        ];

        return [$data];
    }
}
