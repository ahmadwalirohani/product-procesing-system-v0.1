<?php
namespace App\Reports;

use App\Http\Resources\GlobalModelResource;
use App\Models\BackupLog;
use App\Models\Currency;
use App\Models\ExpenseIncomeCode;
use App\Models\SystemInfo;
use App\Models\Unit;
use App\Models\User;
use App\Models\UserLog;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class SettingReports
{
    public static function get_user_resource(object $payload): JsonResource
    {
        return new GlobalModelResource(
            User::paginate(
                $payload->options->itemsPerPage < 0 ? 100000 : $payload->options->itemsPerPage
            )
        );
    }

    public static function get_unit_resource(object $payload): JsonResource
    {
        return new GlobalModelResource(
            Unit::paginate(
                $payload->options->itemsPerPage < 0 ? 100000 : $payload->options->itemsPerPage
            )
        );
    }

    public static function get_currencies_resource(object $payload): JsonResource
    {
        return new GlobalModelResource(
            Currency::paginate(
                $payload->options->itemsPerPage < 0 ? 100000 : $payload->options->itemsPerPage
            )
        );
    }

    public static function get_system_info()
    {
        return response()->json(
            SystemInfo::find(1)
            ,
            200
        );
    }

    public static function get_currency_rates(?object $payload = null)
    {
        $exchangeRatesMax = [];
        $count = 0;
        $currency = Currency::all();
        foreach ($currency as $key) {
            $id = DB::select("SELECT MAX(exchange_rates.id) as id FROM exchange_rates , currencies WHERE exchange_rates.currency_id = currencies.id AND currencies.id = ?", [intval($key->id)]);
            $exchangeRatesMax[$count] = DB::select("SELECT exchange_rates.amount, exchange_rates.currency_id,status, exchange_rates.rate, exchange_rates.default_currency_id , currencies.name as label ,currencies.symbol, currencies.id as value,currencies.is_default FROM exchange_rates,currencies  WHERE exchange_rates.currency_id = currencies.id AND exchange_rates.id = ?", [intval(!empty($id) ? $id[0]->id : 0)])[0];
            $count++;
        }
        return response()->json(collect($exchangeRatesMax), 200);
    }

    public static function get_expense_income_codes(object $payload)
    {
        return new GlobalModelResource(
            ExpenseIncomeCode::paginate(
                $payload->options->itemsPerPage < 0 ? 100000 : $payload->options->itemsPerPage
            )
        );
    }

    public static function get_backup_history(object $payload)
    {
        return new GlobalModelResource(
            BackupLog::with('user')->paginate(
                $payload->options->itemsPerPage < 0 ? 100000 : $payload->options->itemsPerPage
            )
        );
    }
    public static function take_backup(object $payload)
    {
        //MySQL server and database
        $dbhost = config('database.connections.mysql.host');
        $dbuser = config('database.connections.mysql.username');
        $dbpass = config('database.connections.mysql.password');
        $dbname = config('database.connections.mysql.database');
        $dbport = config('database.connections.mysql.port');
        $tables = '*';
        $link = mysqli_connect($dbhost, $dbuser, $dbpass, $dbname, $dbport);
        // Check connection
        if (mysqli_connect_errno()) {
            echo "Failed to connect to MySQL: " . mysqli_connect_error();
            exit;
        }
        mysqli_query($link, "SET NAMES 'utf8'");
        //get all of the tables
        if ($tables == '*') {
            $tables = array();
            $result = mysqli_query($link, 'SHOW TABLES');
            while ($row = mysqli_fetch_row($result)) {
                $tables[] = $row[0];
            }
        } else {
            $tables = is_array($tables) ? $tables : explode(',', $tables);
        }
        $return = '';
        //cycle through
        foreach ($tables as $table) {
            $result = mysqli_query($link, 'SELECT * FROM ' . $table);
            $num_fields = mysqli_num_fields($result);
            $num_rows = mysqli_num_rows($result);

            $return .= 'DROP TABLE IF EXISTS ' . $table . ';';
            $row2 = mysqli_fetch_row(mysqli_query($link, 'SHOW CREATE TABLE ' . $table));
            $return .= "\n\n" . $row2[1] . ";\n\n";
            $counter = 1;
            //Over tables
            for ($i = 0; $i < $num_fields; $i++) { //Over rows
                while ($row = mysqli_fetch_row($result)) {
                    if ($counter == 1) {
                        $return .= 'INSERT INTO ' . $table . ' VALUES(';
                    } else {
                        $return .= '(';
                    }

                    //Over fields
                    for ($j = 0; $j < $num_fields; $j++) {
                        $row[$j] = addslashes($row[$j]);
                        $row[$j] = str_replace("\n", "\\n", $row[$j]);
                        if (isset($row[$j])) {
                            $return .= '"' . $row[$j] . '"';
                        } else {
                            $return .= '""';
                        }
                        if ($j < ($num_fields - 1)) {
                            $return .= ',';
                        }
                    }
                    if ($num_rows == $counter) {
                        $return .= ");\n";
                    } else {
                        $return .= "),\n";
                    }
                    ++$counter;
                }
            }
            $return .= "\n\n\n";
        }
        $fileName = 'storage/backups/' . 'SystemDB' . '-db-backup-' . time() . '-' . (md5(implode(',', $tables))) . '.db';
        $handle = fopen($fileName, 'w+');
        fwrite($handle, Crypt::encryptString($return));
        $backup = new BackupLog();
        $backup->file = $fileName;
        $backup->size = filesize($fileName);
        $backup->created_user_id = auth()->id();
        $backup->save();
        //return response()->download($fileName);
        return response()->json('success', 200);
    }

    public static function get_currencies_as_options(?object $payload): JsonResource
    {
        return new GlobalModelResource(
            Currency::all([
                'id',
                'name',
                'status'
            ])
        );
    }

    public static function get_currencies_as_items(?object $payload): JsonResource
    {
        return new GlobalModelResource(
            Currency::where('status', 1)->get()
        );
    }

    public static function get_expense_codes_as_items(object $payload): JsonResource
    {
        return new GlobalModelResource(
            ExpenseIncomeCode::where([
                'status' => 1,
                'type' => 'expense'
            ])->get()
        );
    }

    public static function get_expense_income_as_items(object $payload): JsonResource
    {
        return new GlobalModelResource(
            ExpenseIncomeCode::where('status', 1)
                ->get()
        );
    }

    public static function get_user_logs(object $payload): JsonResource
    {
        return new GlobalModelResource(
            UserLog::with('user')
                ->whereBetween(DB::raw('DATE(created_at)'), [$payload->start_date, $payload->end_date])
                ->get()
        );
    }
}
