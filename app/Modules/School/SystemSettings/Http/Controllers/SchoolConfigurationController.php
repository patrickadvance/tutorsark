<?php

namespace App\Modules\School\SystemSettings\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Modules\School\SystemSettings\Http\Requests\SchoolConfigurationRequest;
use App\Modules\School\SystemSettings\Support\SchoolConfigurationSchema;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Inertia\Inertia;
use Inertia\Response;

class SchoolConfigurationController extends Controller
{
    /**
     * Display the school configuration page.
     * 
     * @return \Inertia\Response
     */
    public function index(): Response
    {
        /** @var School $school */
        $school = tenant();

        return Inertia::render('school/modules/system-settings/SchoolConfiguration', [
            'config' => $this->resolveConfig($school),
            'schema' => SchoolConfigurationSchema::toArray(),
        ]);
    }

    /**
     * Store the school configuration settings.
     * 
     * @param \App\Modules\School\SystemSettings\Http\Requests\SchoolConfigurationRequest $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(SchoolConfigurationRequest $request): RedirectResponse
    {
        // Authorization is handled by the FormRequest's authorize() method
        
        /** @var School $school */
        $school    = tenant();
        $validated = $request->validated();

        $toSave = [];
        foreach (SchoolConfigurationSchema::configurationKeys() as $key) {
            $toSave[$key] = data_get($validated, $key);
        }
        $school->setConfigurations($toSave);

        return redirect()
            ->route('school.system-settings.configurations.index')
            ->with('message', 'Configuration saved successfully.');
    }

    /**
     * Resolve the effective configuration for the school by merging defaults with stored values.
     *
     * @param \App\Models\School $school
     * @return array
     */
    private function resolveConfig(School $school): array
    {
        $defaults = SchoolConfigurationSchema::configurationDefaults();
        $stored   = $school->getConfigurations(SchoolConfigurationSchema::configurationKeys());
        $flat     = array_merge($defaults, array_filter($stored, fn ($v) => $v !== null));

        return Arr::undot($flat);
    }
}
