{{-- The year picker of the analysis pages. Needs $year. --}}
<x-form.select name="year" label="Year" :options="array_combine(\App\Support\AnalysisOptions::years(), \App\Support\AnalysisOptions::years())" :value="$year" :placeholder="null" class="w-32" />
