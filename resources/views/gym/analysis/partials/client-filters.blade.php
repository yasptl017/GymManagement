{{-- Gender, age group and workout level filters of the client analysis pages. Needs $filters. --}}
<x-form.select name="gender" label="Gender" :options="\App\Support\EnquiryOptions::for('gender')" :value="$filters['gender'] ?? null" placeholder="All" class="w-40" />
<x-form.select name="age" label="Age Group" :options="\App\Support\EnquiryOptions::for('age_band')" :value="$filters['age'] ?? null" placeholder="All" class="w-40" />
<x-form.select name="level" label="Level" :options="\App\Support\Demographics::LEVELS" :value="$filters['level'] ?? null" placeholder="All" class="w-40" />
