<?php

namespace Database\Seeders;

use App\Models\Enquiry;
use App\Models\User;
use Illuminate\Database\Seeder;

class EnquirySeeder extends Seeder
{
    /**
     * Add a sample enquiry, with its first follow up, to the demo gym's first branch.
     *
     * Matched by mobile number, so re-seeding never creates a duplicate.
     */
    public function run(): void
    {
        $owner = User::where('email', 'owner@example.com')->first();
        $branch = $owner?->gym?->branches()->orderBy('id')->first();

        if ($branch === null) {
            $this->command?->warn('Run GymOwnerSeeder first: the demo gym was not found.');

            return;
        }

        $trainer = User::where('email', 'shubh.trainer@example.com')->first();

        $enquiry = Enquiry::firstOrNew(['mobile' => '9876543210']);

        if ($enquiry->exists) {
            return;
        }

        $enquiry->fill([
            'customer_first_name' => 'Aarav',
            'customer_last_name' => 'Shah',
            'customer_email' => 'aarav.shah@example.com',
            'country_code' => '+91',
            'mobile_withheld' => false,
            'date_of_birth' => '1997-06-18',
            'enquiry_date' => today(),
            'client_rep_id' => $owner->id,
            'gender' => 'male',
            'address_line_1' => '21 Shivranjani Society',
            'address_line_2' => 'Near Jodhpur Cross Road',
            'source_promotion' => 'instagram',
            'source_enquiry' => 'walk_in',
            'assigned_trainer_id' => $trainer?->id,
            'followup_stage' => 'demo_scheduled',
            'remarks' => 'Wants an evening batch and help with weight loss.',
            'employment_status' => 'working',
            'occupation' => 'Software Engineer',
            'interested_in' => ['weight_training', 'personal_training'],
            'city' => 'Ahmedabad',
            'state' => 'Gujarat',
            'country' => 'India',
            'pincode' => '380015',
        ]);
        $enquiry->forceFill(['branch_id' => $branch->id, 'created_by' => $owner->id, 'status' => 'open'])->save();

        $enquiry->followUps()->make([
            'type' => 'enquiry',
            'assigned_to_id' => $owner->id,
            'response' => 'follow_up_again',
            'convertibility' => 'hot',
            'contact_type' => 'in_person',
            'next_followup_date' => today()->addDays(2),
            'comment' => 'Demo Scheduled',
        ])->forceFill(['created_by' => $owner->id])->save();
    }
}
