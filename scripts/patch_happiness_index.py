from pathlib import Path
p=Path("/var/www/clients/client1/web71/web/ebook/practicing-happiness-india-edition/index.html")
s=p.read_text()
s=s.replace("Practicing Happiness - India Edition - India Edition — Table of Contents","Practicing Happiness - India Edition — Table of Contents")
s=s.replace("The sixteen chapters that follow are the complete course.","The introduction and sixteen chapters that follow form the complete course.")
s=s.replace('"We are what we repeatedly do. Excellence, then, is not an act, but a habit."\n    <cite>— Aristotle</cite>','"What we repeatedly practice becomes easier to repeat. Lasting change is built through consistent practice."\n    <cite>— Practicing Happiness</cite>')
s=s.replace("<h2>All Sixteen Chapters</h2>","<h2>Introduction + Sixteen Chapters</h2>")
s=s.replace("The body leads the mind. A deliberate physical gesture of positivity alters brain chemistry — not as metaphor, but as measurable biological fact. The practice begins right here, with the simplest possible act.","Facial expression and physical state can feed back into emotional experience. The effect is usually modest, but the practice is immediate, repeatable, and available in ordinary moments.")
s=s.replace("95% of your behavior, emotional response, and interpretive habits operate below conscious awareness — from a subconscious programmeme installed by repetition and experience. Understanding this is the prerequisite for changing it.","Much of daily behaviour is guided by automatic habits, learned associations, expectations, and responses that operate with little conscious attention. Seeing those patterns clearly is the first step toward changing them.")
intro="""
    <a class="chapter-card" href="chapter-00-introduction.html">
      <div class="ch-number-badge">Intro</div>
      <div class="ch-content">
        <div class="ch-title">Introduction</div>
        <div class="ch-subtitle">What Happiness Means — and Why You Do Not Have to Wait for It</div>
        <div class="ch-teaser">A practical definition of happiness, why useful stress and ambition still matter, and how calm, confidence and joy can become part of the strength that helps you pursue meaningful goals.</div>
      </div>
      <div class="ch-arrow">→</div>
    </a>
"""
marker='    <a class="chapter-card" href="chapter-01-keep-smiling.html">'
if 'chapter-00-introduction.html' not in s:
    s=s.replace(marker,intro+"\n"+marker,1)
s=s.replace("Begin with Chapter 1.","Begin with the Introduction, then continue to Chapter 1.")
s=s.replace('href="chapter-01-keep-smiling.html">Begin With Chapter 1 →','href="chapter-00-introduction.html">Begin With the Introduction →')
p.write_text(s)
print("patched", p)
