# GAN Design Evaluation Rubric

**Purpose**: Evaluate frontend designs in white/black + blue scheme GAN loop  
**Pass threshold**: 7.5/10 (adjustable)  
**Max iterations**: 10 (adjustable)

## Scoring (0-10 per criteria, weighted to final 10-point score)

### 1. Design Quality (weight: 0.35) — Visual Excellence
*0 = Unusable/ugly → 10 = Award-winning*

- Color palette: cohesive, purposeful, maximum 3-4 colors
- Typographic hierarchy: clear, readable, consistent scale
- Overall polish: no visual glitches, consistent spacing
- Would the design make a user want to interact?
- **Key question**: Does the white/black + blue scheme feel intentional and modern?

### 2. Originality (weight: 0.30) — Creative Breakthrough
*0 = Completely generic → 10 = Distinctive/new*

- Unusual but effective layout choices
- Distinctive color work beyond basic blue buttons
- Creative interaction patterns or micro-animations
- Would this design be referenced/imitated?
- **Key question**: Does it push the white/black + blue beyond cliché?

### 3. Craft (weight: 0.25) — Attention to Detail
*0 = Rough/unpolished → 10 = Pixel-perfect*

- Spacing consistency (8px grid system)
- Border radius uniformity (same radius everywhere)
- Focus states on ALL interactive elements
- No broken layouts at common viewports (mobile/desktop)
- Hover states on buttons/links
- **Key question**: Is every detail polished, or are there rough edges?

### 3. Functionality (weight: 0.10) — Basic Usability
*0 = Broken → 10 = All core tasks work*

- Can user scan QR → view menu → place order?
- Forms validate and submit without errors
- Navigation works keyboard-only
- No JavaScript errors in console
- Works in Chrome + at least one other browser
- **Key question**: Can a user complete the primary workflow without confusion?

---

## Final Score Calculation

```
final = (designQuality × 0.35) + (originality × 0.30) + (craft × 0.25) + (functionality × 0.10)
```

*Each sub-score is 0-10, so max final = 10.0*

**Pass**: final ≥ threshold (default 7.5)  
**Fail**: final < threshold → generate new design

## Evaluation Prompt for Evaluator Agent

> You are evaluating a frontend design against a white/black + blue color scheme.
> 
> Score 0-10 on each criteria honestly. Be strict — a 10/10 should be genuinely exceptional and award-worthy in visual design.
> 
> Remember: Originality weighted higher (0.30) than craft (0.25) — reward creative risk-taking even if polish isn't perfect. Functionality (0.10) is gatekeeping but shouldn't dominate if visual design is strong.
> 
> If final score < 7.5, provide specific feedback on what to improve and the generator should iterate.