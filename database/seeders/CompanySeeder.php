<?php

namespace Database\Seeders;

use App\Models\Company;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    public function run(): void
    {
        $companies = [
            [
                'code' => 'NMS',
                'name' => 'CV. NUSA MANDIRI SENTOSA',
                'type' => 'CV',
                'address' => 'Gedung Sillo Tower Lt. 5, Jl. Raya Pelabuhan No. 12, Tanjung Priok, Jakarta Utara 14310',
                'phone' => '(021) 4390-1288',
                'email' => 'procurement.nms@sillogroup.co.id',
                'npwp' => '02.481.932.1-041.000',
                'default_receiver_name' => 'Finance & Accounting',
                'default_receiver_title' => 'Admin Finance CV. NMS',
            ],
            [
                'code' => 'SLM',
                'name' => 'PT. SAMUDRA LOGISTIK MARITIM',
                'type' => 'PT',
                'address' => 'Gedung Sillo Tower Lt. 5, Jl. Raya Pelabuhan No. 12, Tanjung Priok, Jakarta Utara 14310',
                'phone' => '(021) 4390-1289',
                'email' => 'finance.slm@sillogroup.co.id',
                'npwp' => '01.592.831.4-041.000',
                'default_receiver_name' => 'Finance Dept',
                'default_receiver_title' => 'Admin Finance PT. SLM',
            ],
            [
                'code' => 'TIP',
                'name' => 'PT. TRANS INDO PACIFIC',
                'type' => 'PT',
                'address' => 'Gedung Sillo Tower Lt. 6, Jl. Raya Pelabuhan No. 12, Tanjung Priok, Jakarta Utara 14310',
                'phone' => '(021) 4390-1290',
                'email' => 'finance.tip@sillogroup.co.id',
                'npwp' => '03.782.190.2-041.000',
                'default_receiver_name' => 'Finance & Billing',
                'default_receiver_title' => 'Admin Finance PT. TIP',
            ],
            [
                'code' => 'SSM',
                'name' => 'PT. SAMUDRA SUKSES MAKMUR',
                'type' => 'PT',
                'address' => 'Gedung Sillo Tower Lt. 6, Jl. Raya Pelabuhan No. 12, Tanjung Priok, Jakarta Utara 14310',
                'phone' => '(021) 4390-1291',
                'email' => 'finance.ssm@sillogroup.co.id',
                'npwp' => '01.992.381.5-041.000',
                'default_receiver_name' => 'Finance Accounting',
                'default_receiver_title' => 'Admin Finance PT. SSM',
            ],
            [
                'code' => 'SIM',
                'name' => 'PT. SAMUDRA INDO MANDIRI',
                'type' => 'PT',
                'address' => 'Gedung Sillo Tower Lt. 7, Jl. Raya Pelabuhan No. 12, Tanjung Priok, Jakarta Utara 14310',
                'phone' => '(021) 4390-1292',
                'email' => 'finance.sim@sillogroup.co.id',
                'npwp' => '01.321.456.7-041.000',
                'default_receiver_name' => 'Finance Dept',
                'default_receiver_title' => 'Admin Finance PT. SIM',
            ],
            [
                'code' => 'ITN',
                'name' => 'PT. INTI TRANS NUSANTARA',
                'type' => 'PT',
                'address' => 'Gedung Sillo Tower Lt. 7, Jl. Raya Pelabuhan No. 12, Tanjung Priok, Jakarta Utara 14310',
                'phone' => '(021) 4390-1293',
                'email' => 'finance.itn@sillogroup.co.id',
                'npwp' => '02.112.443.9-041.000',
                'default_receiver_name' => 'Finance & AP',
                'default_receiver_title' => 'Admin Finance PT. ITN',
            ],
        ];

        foreach ($companies as $comp) {
            Company::updateOrCreate(['code' => $comp['code']], $comp);
        }
    }
}
