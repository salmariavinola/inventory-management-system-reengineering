<?php

namespace App\Filament\Support;

use Filament\Tables\Columns\TextColumn;

/**
 * Kolom created_at dan updated_at yang dipakai hampir semua tabel resource.
 *
 * Parameter $hiddenByDefault:
 *   true  = bisa di-toggle, tersembunyi secara bawaan
 *   false = bisa di-toggle, tampil secara bawaan
 *   null  = tidak bisa di-toggle
 */
class TimestampColumns
{
    /**
     * @return array<TextColumn>
     */
    public static function make(?bool $createdAtHiddenByDefault = true, ?bool $updatedAtHiddenByDefault = true): array
    {
        return [
            self::column('created_at', $createdAtHiddenByDefault),
            self::column('updated_at', $updatedAtHiddenByDefault),
        ];
    }

    public static function column(string $name, ?bool $hiddenByDefault = true): TextColumn
    {
        $column = TextColumn::make($name)
            ->dateTime()
            ->sortable();

        if ($hiddenByDefault !== null) {
            $column->toggleable(isToggledHiddenByDefault: $hiddenByDefault);
        }

        return $column;
    }
}
