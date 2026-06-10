<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $primaryKey = 'key';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    /**
     * Retrieve a setting value by key.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        $setting = self::find($key);
        if ($setting === null) {
            return $default;
        }

        $val = $setting->value;

        // Explicit boolean string values take priority
        if ($val === 'true')  return true;
        if ($val === 'false') return false;

        // Numeric strings: return as int or float (NOT bool)
        // '1' and '0' are treated as integers here unless the default is a bool,
        // in which case we coerce to match the expected type.
        if (is_numeric($val)) {
            $numeric = strpos($val, '.') !== false ? (float)$val : (int)$val;
            // If the caller's default is boolean, coerce the numeric to bool
            if (is_bool($default)) {
                return (bool)$numeric;
            }
            return $numeric;
        }

        return $val;
    }

    /**
     * Set/Update a setting value by key.
     *
     * @param string $key
     * @param mixed $value
     * @return Setting
     */
    public static function set(string $key, $value)
    {
        // Convert boolean to string representation
        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }

        return self::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }
}
