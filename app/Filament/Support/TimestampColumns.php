<?php

namespace App\Filament\Support;

use Filament\Tables\Columns\TextColumn;

/**
 * Kolom created_at dan updated_at yang dipakai hampir semua tabel resource.
 *
 * created()        : created_at, bisa ditampilkan, tersembunyi secara bawaan
 * createdVisible() : created_at, bisa disembunyikan, tampil secara bawaan
 * createdFixed()   : created_at, selalu tampil (tidak bisa disembunyikan)
 * updated()        : updated_at, bisa ditampilkan, tersembunyi secara bawaan
 * updatedFixed()   : updated_at, selalu tampil (tidak bisa disembunyikan)
 */
class TimestampColumns
{
    public static function created(): TextColumn
    {
        return self::dateTimeColumn('created_at')
            ->toggleable(isToggledHiddenByDefault: true);
    }

    public static function createdVisible(): TextColumn
    {
        return self::dateTimeColumn('created_at')
            ->toggleable(isToggledHiddenByDefault: false);
    }

    public static function createdFixed(): TextColumn
    {
        return self::dateTimeColumn('created_at');
    }

    public static function updated(): TextColumn
    {
        return self::dateTimeColumn('updated_at')
            ->toggleable(isToggledHiddenByDefault: true);
    }

    public static function updatedFixed(): TextColumn
    {
        return self::dateTimeColumn('updated_at');
    }

    private static function dateTimeColumn(string $name): TextColumn
    {
        return TextColumn::make($name)
            ->dateTime()
            ->sortable();
    }
}
