# GAN Design Loop

## Overview
Two-agent loop: Generator creates designs → Evaluator scores against rubric → Iterate if below threshold.

## Configuration
- `spec.md`: Design brief (color scheme, components, requirements)
- `eval-rubric.md`: Weighted scoring rubric
- `loop.md`: This file — loop control and next-steps logic

## Loop Parameters (set via command or environment)
- `--max-iterations` (default: 10): Maximum generator/evaluator cycles
- `--pass-threshold` (default: 7.5): Weighted score to stop/accept design
- `--save-designs`: Whether to save each iteration's output

## Loop Phases

### Phase 1: Generator
Reads `spec.md` and creates a design solution. Emits:
- Designed HTML/Tailwind CSS (or framework-specific)
- `iteration-XX/` directory with the design
- `iteration-XX/score.txt` with raw scores if available
- Summary of design decisions made

### Phase 2: Evaluator
Reads the generated design + `eval-rubric.md` and scores it. Emits:
- `score: N.N/10` weighted sum
- Per-criteria scores: designQuality, originality, craft, functionality
- Specific feedback on what to improve
- `pass: true/false` based on threshold

### Phase 3: Decision
- If `pass >= threshold`: ✅ Accept design, loop ends
- If `pass < threshold` AND `iteration < max-iterations`: 🔄 Generator iterates, loop continues
- If `pass < threshold` AND `iteration >= max-iterations`: ⚠️ Best design accepted with notes, loop ends

## Iteration Workflow

```
iteration-0/  (baseline or previous design)
    ↓ Generator reads spec.md
iteration-1/  (first design attempt)
    ↓ Evaluator reads + scores
iteration-2/  (improved design)
    ↓ Evaluator reads + scores
... continues until pass or max-iterations
```

## File Conventions
- Designs saved as `resources/views/` modifications OR standalone HTML/CSS files
- Scores in `iteration-XX/score.json` or `iteration-XX/score.txt`
- Generator prompt decisions logged in `iteration-XX/decisions.txt`
- Evaluator feedback in `iteration-XX/feedback.txt`

## Example Run

```bash
# Run the GAN design loop
php -r '
$maxIterations = 10;
$passThreshold = 7.5;
$iterations = [];

for ($i = 1; $i <= $maxIterations; $i++) {
    // 1. Generator: create design based on spec.md
    echo "=== Iteration $i: Generating design ===\n";
    
    // Simulate design generation
    $design = generateDesignFromSpec("gan-harness/spec.md");
    file_put_contents("gan-harness/iteration-$i/design.html", $design);
    
    // 2. Evaluator: score the design
    echo "=== Iteration $i: Evaluating design ===\n";
    $score = evaluateDesign("gan-harness/iteration-$i/design.html", "gan-harness/eval-rubric.md");
    file_put_contents("gan-harness/iteration-$i/score.txt", $score);
    file_put_contents("gan-harness/iteration-$i/feedback.txt", $score["feedback"]);
    
    $iterations[] = ["iteration" => $i, "score" => $score["weighted"], "pass" => $score["weighted"] >= $passThreshold];
    
    // 3. Decision
    if ($score["weighted"] >= $passThreshold) {
        echo "PASS: Score {$score["weighted"]} >= {$passThreshold}. Design accepted.\n";
        break;
    }
    
    echo "Score {$score["weighted"]} < {$passThreshold}. Iterating...\n";
}

# Print summary
echo "\n=== Loop Summary ===\n";
foreach ($iterations as $it) {
    echo "Iteration {$it["iteration"]}: Score {$it["score"]} {$it["pass"] ? "✅ PASS" : "❌ CONTINUE"}\n";
}
'
'
```

## Generator Prompt (what tells the design creator)
> You are a frontend designer creating a white/black + blue UI design.
> Primary goal: visual excellence. A stunning half-finished app beats a functional ugly one.
> Use the spec.md as absolute requirements. The eval-rubric.md weights are: Design Quality 0.35, Originality 0.30, Craft 0.25, Functionality 0.10.
> Score will be computed by the evaluator. If you score below 7.5, you will iterate.
> **Crucial**: Originality is weighted highest after design quality — take creative leaps with layout, typography, or subtle animation. Don't just copy existing patterns.
> 
> Output: HTML structure + Tailwind CSS classes that implement the white/black + blue scheme. Include comments explaining design decisions relative to the spec.

## Evaluator Prompt (what scores the design)
> You are evaluating a frontend design against the white/black + blue GAN scheme.
> 
> Read the design in `iteration-XX/design.html`. Then read `eval-rubric.md` for criteria weights.
> 
> Score 0-10 on each criteria:
> - Design Quality (0.35): Visual cohesion, color purpose, typography hierarchy, overall polish
> - Originality (0.30): Creative risks, distinctive choices beyond cliché, creative typography/layout
> - Craft (0.25): Spacing consistency, border-radius uniformity, focus states, no broken layouts
> - Functionality (0.10): Can user complete primary workflow? Forms work? Navigation works?
> 
> Compute weighted sum: final = (dQ×0.35) + (orig×0.30) + (craft×0.25) + (func×0.10)
> 
> If final >= 7.5: pass = true, design is acceptable
> If final < 7.5: pass = false, provide specific feedback on what to improve
> 
> Be strict but honest. A 10/10 should be genuinely exceptional visually.