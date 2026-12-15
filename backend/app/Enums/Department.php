<?php

namespace App\Enums;

/**
 * The FabLab's three departments. A product, raw material or texture can
 * belong to one, and the Inventory of Materials report is split by them.
 *
 * The nullable `department` column on products, raw_materials and textures
 * holds the value text. Admins pick it on the add and edit forms, validated
 * against values(). Admin\ReportController prints a section per department
 * in values() order, then Uncategorized for items with none, and
 * Services\Reports\Import\MaterialsDocxParser matches an imported report's
 * headings back to them. Renaming a value means updating the rows too: the
 * report leaves out a row whose text matches no department.
 */
enum Department: string
{
    case DigitalCustomizationCenter = 'Digital Customization Center';
    case BookProduction = 'Book Production';
    case Woodworks = 'Woodworks';

    /**
     * @return array<string> The canonical ordering used in reports.
     */
    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }
}
