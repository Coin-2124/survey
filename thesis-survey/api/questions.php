<?php
/**
 * questions.php
 * Canonical list of Likert-scale question keys, grouped by section.
 * Keep this in sync with the statements rendered in survey/index.html —
 * if you edit the wording there, you only need to update SECTION_LABELS
 * below if you add/remove a statement (the key count must match).
 */

const LIKERT_SECTIONS = [
    'b' => ['label' => 'Digital Infrastructure Quality', 'count' => 10],
    'c' => ['label' => 'Technology Adoption',             'count' => 8],
    'd' => ['label' => 'Organizational Learning',         'count' => 6],
    'e' => ['label' => 'Data Analytics Capability',       'count' => 5],
    'f' => ['label' => 'Leadership Creativity',           'count' => 5],
    'g' => ['label' => 'Firm Performance',                'count' => 7],
];

/** Returns the full ordered list of valid question keys, e.g. ['b1',...,'g7']. */
function all_question_keys(): array
{
    $keys = [];
    foreach (LIKERT_SECTIONS as $prefix => $meta) {
        for ($i = 1; $i <= $meta['count']; $i++) {
            $keys[] = $prefix . $i;
        }
    }
    return $keys;
}

const VALID_FIRM_TYPES        = ['manufacturing', 'services', 'retail', 'it', 'other'];
const VALID_EMPLOYEES         = ['1-10', '11-49', '50-249', '250+'];
const VALID_YEARS_OPERATION   = ['<5', '5-10', '11-20', '>20'];
const VALID_POSITIONS         = ['ceo', 'data_analyst', 'it_personnel', 'supply_chain_manager'];
const VALID_YEARS_IN_POSITION = ['<2', '2-5', '6-10', '>20'];
const VALID_INDUSTRY_SECTORS  = ['banking_finance', 'telecommunication', 'healthcare', 'education', 'logistics'];
