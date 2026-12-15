<?php

namespace App\Services\Reports\Concerns;

use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\SimpleType\Jc;

/**
 * The CSPC letterhead and footer rule shared by every Word (.docx) report.
 *
 * addLetterhead() lays out a borderless table: the college logo
 * (public/img/CSPC-LOGO.png, left out if the file is missing) beside
 * "Republic of the Philippines", "CAMARINES SUR POLYTECHNIC COLLEGES",
 * "Nabua, Camarines Sur" and "PRODUCTION AND ENTREPRENEURIAL DEVELOPMENT
 * SERVICES", with a blue rule under it. addBlueFooter() puts a blue rule
 * in the page footer. The Equipment, Materials, Orders and Sales docx
 * generators in this folder use it.
 */
trait BuildsLetterhead
{
    private function addLetterhead(PhpWord $word, Section $section): void
    {
        $word->addTableStyle('LetterheadTable', [
            'borderSize' => 0,
            'cellMargin' => 0,
        ]);

        $table = $section->addTable('LetterheadTable');
        $table->addRow();

        $logoCell = $table->addCell(1500, ['valign' => 'center']);
        $logoPath = public_path('img/CSPC-LOGO.png');
        if (is_file($logoPath)) {
            $logoCell->addImage($logoPath, [
                'width' => 75,
                'height' => 75,
                'alignment' => Jc::START,
            ]);
        }

        // Spacer column to provide a small gap between the logo and the text.
        $table->addCell(120, ['valign' => 'center']);

        $textCell = $table->addCell(8500, ['valign' => 'center']);
        $leftAlign = ['alignment' => Jc::START, 'spaceAfter' => 0];
        $textCell->addText(
            'Republic of the Philippines',
            ['name' => 'Arial', 'italic' => true, 'size' => 11],
            $leftAlign
        );
        $textCell->addText(
            'CAMARINES SUR POLYTECHNIC COLLEGES',
            ['name' => 'Arial', 'bold' => true, 'size' => 11],
            $leftAlign
        );
        $textCell->addText(
            'Nabua, Camarines Sur',
            ['name' => 'Arial', 'italic' => true, 'size' => 11],
            $leftAlign
        );
        $textCell->addText(
            'PRODUCTION AND ENTREPRENEURIAL DEVELOPMENT SERVICES',
            ['name' => 'Arial', 'bold' => true, 'size' => 11],
            $leftAlign
        );

        $section->addText('', [], [
            'borderBottomSize' => 12,
            'borderBottomColor' => '4F81BD',
            'spaceBefore' => 60,
            'spaceAfter' => 240,
        ]);
    }

    private function addBlueFooter(Section $section): void
    {
        $footer = $section->addFooter();

        $footer->addText('', [], [
            'borderTopSize' => 12,
            'borderTopColor' => '4F81BD',
            'spaceAfter' => 0,
        ]);
    }
}
