<?php

namespace Tests\Unit;

use Easi\DB2\Database\DB2Connection;
use Illuminate\Database\Eloquent\Model;
use Tests\Unit\Helpers\FakePDO;

function schemaBuilderTestConnection(array $rows): DB2Connection
{
    $pdo = new FakePDO();
    $pdo->selectResults = $rows;

    $connection = new DB2Connection($pdo, 'TESTDB', '', [
        'driver' => 'db2_ibmi_odbc',
        'schema' => 'test',
    ]);

    $connection->useDefaultSchemaGrammar();

    return $connection;
}

function columnRows(array $names): array
{
    return array_map(fn (string $name) => (object) ['column_name' => $name], $names);
}

describe('getColumnListing', function () {
    // The catalog stores folded names in upper case; Eloquent's $guarded check compares them to lower-case attributes.
    it('returns the column names in lower case', function () {
        $builder = schemaBuilderTestConnection(columnRows(['SKU', 'UNIT_PRICE']))->getSchemaBuilder();

        expect($builder->getColumnListing('products'))->toBe(['sku', 'unit_price']);
    });

    it('still finds columns case-insensitively', function () {
        $builder = schemaBuilderTestConnection(columnRows(['SKU']))->getSchemaBuilder();

        expect($builder->hasColumn('products', 'SKU'))->toBeTrue()
            ->and($builder->hasColumn('products', 'sku'))->toBeTrue();
    });
});

describe('a model with $guarded', function () {
    it('keeps lower-case attributes and still blocks guarded and unknown ones', function () {
        $model = new class extends Model
        {
            protected $table = 'products';

            protected $guarded = ['id'];

            public function getConnection(): DB2Connection
            {
                return schemaBuilderTestConnection(columnRows(['ID', 'SKU', 'UNIT_PRICE']));
            }
        };

        $model->fill(['id' => 1, 'sku' => 'A-100', 'unit_price' => 5, 'colour' => 'red']);

        expect($model->getAttributes())->toBe(['sku' => 'A-100', 'unit_price' => 5]);
    });
});

describe('getAllTables', function () {
    it('returns schema-qualified table names in lower case', function () {
        $connection = schemaBuilderTestConnection([(object) ['table_name' => 'TEST.PRODUCTS'], (object) ['table_name' => 'TEST.ORDERS']]);

        expect($connection->getSchemaBuilder()->getAllTables())->toBe(['test.products', 'test.orders']);
    });
});

// PDO::ATTR_CASE belongs to the consumer: CASE_NATURAL and CASE_UPPER hand back upper-case keys.
describe('with upper-case row keys', function () {
    it('lists the columns', function () {
        $builder = schemaBuilderTestConnection([(object) ['COLUMN_NAME' => 'SKU']])->getSchemaBuilder();

        expect($builder->getColumnListing('products'))->toBe(['sku']);
    });

    it('lists the tables', function () {
        $builder = schemaBuilderTestConnection([(object) ['TABLE_NAME' => 'TEST.PRODUCTS']])->getSchemaBuilder();

        expect($builder->getAllTables())->toBe(['test.products']);
    });
});
