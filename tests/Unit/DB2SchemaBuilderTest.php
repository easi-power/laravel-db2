<?php

namespace Tests\Unit;

use Easi\DB2\Database\DB2Connection;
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

describe('getAllTables', function () {
    it('returns schema-qualified table names in lower case', function () {
        $connection = schemaBuilderTestConnection([(object) ['table_name' => 'TEST.PRODUCTS'], (object) ['table_name' => 'TEST.ORDERS']]);

        expect($connection->getSchemaBuilder()->getAllTables())->toBe(['test.products', 'test.orders']);
    });

    it('names the listed column so rows are not read by position', function () {
        $sql = schemaBuilderTestConnection([])->getSchemaGrammar()->compileGetAllTables();

        expect($sql)->toContain('as table_name');
    });
});
