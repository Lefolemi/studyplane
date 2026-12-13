<?php

namespace Database\Seeders;

use App\Models\DailyStudyLog;
use App\Models\Deck;
use App\Models\DeckComment;
use App\Models\DeckEntry;
use App\Models\DeckVote;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Database\Seeder;

class PublicDeckSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@studyplane.test')->firstOrFail();
        $member = User::where('email', 'member@studyplane.test')->firstOrFail();

        $adminFolder = Folder::firstOrCreate(
            ['user_id' => $admin->id, 'name' => 'University Core Curriculum'],
            ['color' => '#4F46E5', 'sort_order' => 1]
        );

        $memberFolder = Folder::firstOrCreate(
            ['user_id' => $member->id, 'name' => 'Exam Prep & Revision'],
            ['color' => '#059669', 'sort_order' => 1]
        );

        $decksData = [
            // 1. Computer Science - Flashcards
            [
                'owner' => $admin,
                'folder_id' => $adminFolder->id,
                'title' => 'Data Structures & Big-O Complexity',
                'description' => 'Essential time and space complexities for arrays, trees, hash tables, and graph traversal algorithms.',
                'category' => 'computer_science',
                'tags' => ['algorithms', 'big-o', 'data-structures', 'cs101'],
                'mode' => 'flashcard',
                'visibility' => 'public',
                'is_pinned' => true,
                'saves_count' => 48,
                'likes_count' => 34,
                'entries' => [
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => 'Hash Table — Average vs. Worst-Case Lookup Time',
                        'back_content' => 'Average: O(1) | Worst-Case: O(n) when all keys collide into a single bucket.',
                        'explanation' => 'Using separate chaining with balanced trees (like Java HashMap) improves worst-case lookup to O(log n).',
                    ],
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => 'Binary Search Tree (Balanced vs. Skewed) Search Complexity',
                        'back_content' => 'Balanced (AVL / Red-Black): O(log n) | Unbalanced / Skewed: O(n).',
                        'explanation' => 'Self-balancing rotations guarantee logarithmic tree height.',
                    ],
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => 'Merge Sort — Time & Auxiliary Space Complexity',
                        'back_content' => 'Time: O(n log n) in best, average, and worst cases | Space: O(n) auxiliary array.',
                        'explanation' => 'Merge sort is stable and predictable, making it ideal for linked lists and external sorting.',
                    ],
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => 'Quick Sort — Average vs. Worst-Case Time Complexity',
                        'back_content' => 'Average: O(n log n) | Worst-Case: O(n²) when pivot consistently picks min/max element.',
                        'explanation' => 'Randomized pivot selection or median-of-three prevents quadratic degradation.',
                    ],
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => 'Breadth-First Search (BFS) vs. Depth-First Search (DFS) Space Complexity',
                        'back_content' => 'BFS: O(V) queue width | DFS: O(h) recursion stack height (O(V) worst case).',
                        'explanation' => 'BFS finds shortest paths in unweighted graphs; DFS excels at cycle detection and topological sorting.',
                    ],
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => 'Dijkstra’s Shortest Path Algorithm (Binary Heap)',
                        'back_content' => 'Time: O((V + E) log V) | Requires non-negative edge weights.',
                        'explanation' => 'For negative edge weights without negative cycles, use Bellman-Ford in O(VE) time.',
                    ],
                ],
            ],

            // 2. Computer Science - Quiz
            [
                'owner' => $admin,
                'folder_id' => $adminFolder->id,
                'title' => 'Relational Databases & SQL Normalization Quiz',
                'description' => 'Comprehensive midterm practice covering ACID properties, indexing, normal forms (1NF–BCNF), and transactions.',
                'category' => 'computer_science',
                'tags' => ['sql', 'databases', 'normalization', 'acid'],
                'mode' => 'quiz',
                'visibility' => 'public',
                'is_pinned' => false,
                'saves_count' => 62,
                'likes_count' => 41,
                'entries' => [
                    [
                        'entry_type' => 'mcq',
                        'prompt' => 'Which normal form eliminates transitive dependencies between non-key attributes?',
                        'options' => ['First Normal Form (1NF)', 'Second Normal Form (2NF)', 'Third Normal Form (3NF)', 'Fourth Normal Form (4NF)'],
                        'correct_answer' => ['Third Normal Form (3NF)'],
                        'explanation' => '3NF requires a table to be in 2NF and have no non-prime attribute transitively dependent on a candidate key.',
                    ],
                    [
                        'entry_type' => 'multi_select',
                        'prompt' => 'Select all properties guaranteed by ACID database transactions:',
                        'options' => ['Atomicity', 'Concurrency', 'Isolation', 'Durability', 'Eventual Consistency'],
                        'correct_answer' => ['Atomicity', 'Isolation', 'Durability'],
                        'explanation' => 'ACID stands for Atomicity, Consistency, Isolation, and Durability.',
                    ],
                    [
                        'entry_type' => 'true_false',
                        'prompt' => 'Adding a B-Tree index to every column in a write-heavy table improves INSERT and UPDATE throughput.',
                        'options' => ['True', 'False'],
                        'correct_answer' => ['False'],
                        'explanation' => 'Every index must be updated on INSERT, UPDATE, and DELETE, increasing write overhead and storage.',
                    ],
                    [
                        'entry_type' => 'mcq',
                        'prompt' => 'Which SQL isolation level prevents dirty reads and non-repeatable reads, but still allows phantom reads?',
                        'options' => ['Read Uncommitted', 'Read Committed', 'Repeatable Read', 'Serializable'],
                        'correct_answer' => ['Repeatable Read'],
                        'explanation' => 'Repeatable Read locks read rows for the transaction duration, though newly inserted range rows (phantoms) may still appear in standard SQL.',
                    ],
                    [
                        'entry_type' => 'short_answer',
                        'prompt' => 'What SQL keyword removes duplicate rows from a SELECT query result set?',
                        'options' => null,
                        'correct_answer' => ['DISTINCT'],
                        'explanation' => 'SELECT DISTINCT filters out duplicate rows from the output.',
                    ],
                ],
            ],

            // 3. Languages - Flashcards
            [
                'owner' => $member,
                'folder_id' => $memberFolder->id,
                'title' => 'Japanese JLPT N5 Essential Verbs & Kanji',
                'description' => 'High-frequency JLPT N5 verbs with hiragana readings, polite masu-forms, and English meanings.',
                'category' => 'languages',
                'tags' => ['japanese', 'jlpt-n5', 'kanji', 'vocabulary'],
                'mode' => 'flashcard',
                'visibility' => 'public',
                'is_pinned' => true,
                'saves_count' => 79,
                'likes_count' => 56,
                'entries' => [
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => '食べる (たべる / taberu)',
                        'back_content' => 'To eat | Polite form: 食べます (tabemasu)',
                        'explanation' => 'Ru-verb (Ichidan). Example: 朝ごはんを食べます (I eat breakfast).',
                    ],
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => '飲む (のむ / nomu)',
                        'back_content' => 'To drink | Polite form: 飲みます (nomimasu)',
                        'explanation' => 'U-verb (Godan). Example: 水を飲みます (I drink water).',
                    ],
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => '行く (いく / iku)',
                        'back_content' => 'To go | Polite form: 行きます (ikimasu)',
                        'explanation' => 'U-verb with irregular te-form: 行って (itte).',
                    ],
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => '見る (みる / miru)',
                        'back_content' => 'To see / to watch | Polite form: 見ます (mimasu)',
                        'explanation' => 'Ru-verb (Ichidan). Example: 映画を見ます (I watch a movie).',
                    ],
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => '聞く (きく / kiku)',
                        'back_content' => 'To listen / to ask | Polite form: 聞きます (kikimasu)',
                        'explanation' => 'U-verb (Godan). Te-form: 聞いて (kiite).',
                    ],
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => '勉強する (べんきょうする / benkyou suru)',
                        'back_content' => 'To study | Polite form: 勉強します (benkyou shimasu)',
                        'explanation' => 'Irregular suru-verb compound.',
                    ],
                ],
            ],

            // 4. Sciences - Quiz
            [
                'owner' => $admin,
                'folder_id' => $adminFolder->id,
                'title' => 'Cellular Biology & Molecular Genetics Exam Prep',
                'description' => 'Core organelle functions, DNA replication enzymes, transcription, and cellular respiration checkpoints.',
                'category' => 'sciences',
                'tags' => ['biology', 'genetics', 'cell-biology', 'molecular'],
                'mode' => 'quiz',
                'visibility' => 'public',
                'is_pinned' => false,
                'saves_count' => 53,
                'likes_count' => 38,
                'entries' => [
                    [
                        'entry_type' => 'mcq',
                        'prompt' => 'Which enzyme unwinds the DNA double helix ahead of the replication fork?',
                        'options' => ['DNA Polymerase III', 'Helicase', 'RNA Primase', 'DNA Ligase'],
                        'correct_answer' => ['Helicase'],
                        'explanation' => 'Helicase breaks hydrogen bonds between complementary base pairs to separate the two strands.',
                    ],
                    [
                        'entry_type' => 'mcq',
                        'prompt' => 'Where in a eukaryotic cell does the Citric Acid (Krebs) Cycle occur?',
                        'options' => ['Cytosol', 'Mitochondrial matrix', 'Inner mitochondrial membrane', 'Rough endoplasmic reticulum'],
                        'correct_answer' => ['Mitochondrial matrix'],
                        'explanation' => 'Glycolysis happens in the cytosol, the Krebs cycle in the mitochondrial matrix, and oxidative phosphorylation on the inner membrane.',
                    ],
                    [
                        'entry_type' => 'multi_select',
                        'prompt' => 'Which nitrogenous bases are classified as purines (double-ring structure)?',
                        'options' => ['Adenine (A)', 'Cytosine (C)', 'Guanine (G)', 'Thymine (T)', 'Uracil (U)'],
                        'correct_answer' => ['Adenine (A)', 'Guanine (G)'],
                        'explanation' => 'Adenine and Guanine are purines; Cytosine, Thymine, and Uracil are single-ring pyrimidines.',
                    ],
                    [
                        'entry_type' => 'true_false',
                        'prompt' => 'During translation, ribosomes read mRNA in the 3′ to 5′ direction.',
                        'options' => ['True', 'False'],
                        'correct_answer' => ['False'],
                        'explanation' => 'Ribosomes read mRNA in the 5′ to 3′ direction and synthesize polypeptides from N-terminus to C-terminus.',
                    ],
                ],
            ],

            // 5. Mathematics - Flashcards
            [
                'owner' => $member,
                'folder_id' => $memberFolder->id,
                'title' => 'Calculus I & II Derivatives & Integrals Reference',
                'description' => 'Must-memorize differentiation rules, trigonometric identities, and standard antiderivatives.',
                'category' => 'mathematics',
                'tags' => ['calculus', 'derivatives', 'integrals', 'math'],
                'mode' => 'flashcard',
                'visibility' => 'public',
                'is_pinned' => false,
                'saves_count' => 44,
                'likes_count' => 29,
                'entries' => [
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => 'Derivative of ln(x) for x > 0',
                        'back_content' => 'd/dx [ln(x)] = 1 / x',
                        'explanation' => 'By chain rule, d/dx [ln(u)] = u′ / u.',
                    ],
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => 'Derivative of arctan(x)',
                        'back_content' => 'd/dx [arctan(x)] = 1 / (1 + x²)',
                        'explanation' => 'Correspondingly, ∫ 1 / (1 + x²) dx = arctan(x) + C.',
                    ],
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => 'Integration by Parts Formula',
                        'back_content' => '∫ u dv = u·v − ∫ v du',
                        'explanation' => 'Choose u using LIATE (Logarithmic, Inverse trig, Algebraic, Trigonometric, Exponential).',
                    ],
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => 'Derivative of sec(x)',
                        'back_content' => 'd/dx [sec(x)] = sec(x)·tan(x)',
                        'explanation' => 'Derived by applying the quotient rule to 1 / cos(x).',
                    ],
                ],
            ],

            // 6. Medicine - Quiz
            [
                'owner' => $admin,
                'folder_id' => null,
                'title' => 'Human Physiology & Cardiovascular System Review',
                'description' => 'Cardiac cycle phases, autonomic receptors, blood pressure regulation, and ECG wave interpretation.',
                'category' => 'medicine',
                'tags' => ['anatomy', 'physiology', 'cardiology', 'premed'],
                'mode' => 'quiz',
                'visibility' => 'public',
                'is_pinned' => false,
                'saves_count' => 37,
                'likes_count' => 25,
                'entries' => [
                    [
                        'entry_type' => 'mcq',
                        'prompt' => 'What does the QRS complex on a standard electrocardiogram (ECG) represent?',
                        'options' => ['Atrial depolarization', 'Ventricular depolarization', 'Ventricular repolarization', 'AV nodal delay'],
                        'correct_answer' => ['Ventricular depolarization'],
                        'explanation' => 'P wave = atrial depolarization; QRS complex = ventricular depolarization; T wave = ventricular repolarization.',
                    ],
                    [
                        'entry_type' => 'mcq',
                        'prompt' => 'Which structure acts as the primary physiological pacemaker of the human heart?',
                        'options' => ['Atrioventricular (AV) node', 'Sinoatrial (SA) node', 'Bundle of His', 'Purkinje fibers'],
                        'correct_answer' => ['Sinoatrial (SA) node'],
                        'explanation' => 'Located in the right atrium, the SA node fires spontaneously at 60–100 bpm.',
                    ],
                    [
                        'entry_type' => 'true_false',
                        'prompt' => 'The pulmonary arteries carry oxygenated blood from the right ventricle to the lungs.',
                        'options' => ['True', 'False'],
                        'correct_answer' => ['False'],
                        'explanation' => 'Pulmonary arteries carry deoxygenated blood to the lungs; pulmonary veins return oxygenated blood to the left atrium.',
                    ],
                ],
            ],

            // 7. Business - Flashcards
            [
                'owner' => $member,
                'folder_id' => null,
                'title' => 'Financial Accounting & Corporate Valuation Ratios',
                'description' => 'Key liquidity, profitability, and solvency metrics used in financial statement analysis.',
                'category' => 'business',
                'tags' => ['finance', 'accounting', 'ratios', 'economics'],
                'mode' => 'flashcard',
                'visibility' => 'public',
                'is_pinned' => false,
                'saves_count' => 29,
                'likes_count' => 19,
                'entries' => [
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => 'Current Ratio Formula & Interpretation',
                        'back_content' => 'Current Assets / Current Liabilities — measures short-term liquidity (healthy benchmark typically 1.5–2.0).',
                        'explanation' => 'A ratio below 1.0 indicates short-term obligations exceed liquid assets.',
                    ],
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => 'EBITDA Definition',
                        'back_content' => 'Earnings Before Interest, Taxes, Depreciation, and Amortization.',
                        'explanation' => 'Used to compare operating profitability across companies with different capital structures and tax regimes.',
                    ],
                    [
                        'entry_type' => 'flashcard',
                        'prompt' => 'Return on Equity (ROE)',
                        'back_content' => 'Net Income / Average Shareholders’ Equity',
                        'explanation' => 'Measures how efficiently a company generates profit from equity capital.',
                    ],
                ],
            ],

            // 8. Humanities - Quiz
            [
                'owner' => $admin,
                'folder_id' => null,
                'title' => 'Modern World History & Geopolitics (1900–1991)',
                'description' => 'Key treaties, diplomatic turning points, and Cold War milestones of the 20th century.',
                'category' => 'humanities',
                'tags' => ['history', 'world-history', 'cold-war', 'geopolitics'],
                'mode' => 'quiz',
                'visibility' => 'public',
                'is_pinned' => false,
                'saves_count' => 31,
                'likes_count' => 22,
                'entries' => [
                    [
                        'entry_type' => 'mcq',
                        'prompt' => 'Which 1944 conference established the International Monetary Fund (IMF) and the World Bank?',
                        'options' => ['Yalta Conference', 'Bretton Woods Conference', 'Potsdam Conference', 'Bandung Conference'],
                        'correct_answer' => ['Bretton Woods Conference'],
                        'explanation' => 'Representatives from 44 Allied nations met in Bretton Woods, New Hampshire in July 1944.',
                    ],
                    [
                        'entry_type' => 'true_false',
                        'prompt' => 'The Treaty of Versailles was signed in 1919 following the conclusion of World War I.',
                        'options' => ['True', 'False'],
                        'correct_answer' => ['True'],
                        'explanation' => 'Signed on June 28, 1919, formally ending the state of war between Germany and the Allied Powers.',
                    ],
                    [
                        'entry_type' => 'short_answer',
                        'prompt' => 'In what year did the Berlin Wall fall?',
                        'options' => null,
                        'correct_answer' => ['1989'],
                        'explanation' => 'The Berlin Wall fell on November 9, 1989.',
                    ],
                ],
            ],
        ];

        $createdDecks = [];

        foreach ($decksData as $index => $data) {
            $entries = $data['entries'];

            $deck = Deck::updateOrCreate(
                [
                    'user_id' => $data['owner']->id,
                    'title' => $data['title'],
                ],
                [
                    'folder_id' => $data['folder_id'],
                    'description' => $data['description'],
                    'category' => $data['category'],
                    'tags' => $data['tags'],
                    'mode' => $data['mode'],
                    'visibility' => $data['visibility'],
                    'is_pinned' => $data['is_pinned'],
                    'is_quarantined' => false,
                    'entries_count' => count($entries),
                    'saves_count' => $data['saves_count'],
                    'likes_count' => $data['likes_count'],
                    'dislikes_count' => 0,
                    'sort_order' => $index + 1,
                ]
            );

            // Replace entries cleanly so re-running db:seed is idempotent
            $deck->entries()->delete();

            foreach ($entries as $pos => $entry) {
                DeckEntry::create([
                    'deck_id' => $deck->id,
                    'entry_type' => $entry['entry_type'],
                    'prompt' => $entry['prompt'],
                    'back_content' => $entry['back_content'] ?? null,
                    'options' => $entry['options'] ?? null,
                    'correct_answer' => $entry['correct_answer'] ?? null,
                    'explanation' => $entry['explanation'] ?? null,
                    'sort_order' => $pos + 1,
                ]);
            }

            $createdDecks[] = $deck;
        }

        // Seed realistic votes & comments on the first few public decks
        if (count($createdDecks) >= 3) {
            DeckVote::updateOrCreate(
                ['user_id' => $member->id, 'deck_id' => $createdDecks[0]->id],
                ['vote' => 1]
            );
            DeckVote::updateOrCreate(
                ['user_id' => $admin->id, 'deck_id' => $createdDecks[2]->id],
                ['vote' => 1]
            );

            DeckComment::firstOrCreate(
                ['user_id' => $member->id, 'deck_id' => $createdDecks[0]->id],
                ['body' => 'Super clean Big-O summary—cloned this into my library right before our algorithms midterm!']
            );
            DeckComment::firstOrCreate(
                ['user_id' => $admin->id, 'deck_id' => $createdDecks[2]->id],
                ['body' => 'Great selection of N5 verbs with clear polite forms and te-form notes.']
            );
        }

        // Seed 14 days of study activity logs so Dashboard & Statistics charts are populated
        foreach ([$admin, $member] as $user) {
            for ($daysAgo = 13; $daysAgo >= 0; $daysAgo--) {
                if ($daysAgo % 4 === 2) {
                    continue; // Natural rest days
                }

                DailyStudyLog::updateOrCreate(
                    [
                        'user_id' => $user->id,
                        'study_date' => now()->subDays($daysAgo)->toDateString(),
                    ],
                    [
                        'entries_reviewed' => 12 + (($daysAgo * 5) % 24),
                        'sessions_completed' => 1 + ($daysAgo % 3),
                        'study_seconds' => 420 + (($daysAgo * 110) % 900),
                    ]
                );
            }
        }
    }
}