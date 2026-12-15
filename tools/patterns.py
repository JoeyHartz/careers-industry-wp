#!/usr/bin/env python3
"""
Builds the theme's block patterns (careers-industry/patterns/*.php) from small helpers, so every pattern's block
markup is exactly what the block editor saves (tests/e2e/specs/12-blocks.spec.js checks each one is valid).

    python3 tools/patterns.py
    python3 tools/patterns.py --check     (CI: builds them in a temporary folder and fails if a file differs, or has no generator here)

Edit a pattern here, not in its .php file, then run this. Text uses the design system's block styles
(is-style-eyebrow, is-style-lede, is-style-split…), defined in careers-industry/inc/block-styles.php and assets/css/blocks.css.
"""
import atexit, json, os, shutil, sys, tempfile
DEST=os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'careers-industry', 'patterns')
CHECK='--check' in sys.argv[1:]
OUT=tempfile.mkdtemp() if CHECK else DEST
if CHECK: atexit.register(shutil.rmtree, OUT, True) # removed however the run ends, a generator's error included
def attrs(a): return (' '+json.dumps(a, ensure_ascii=False, separators=(',',':')).replace('--','\\u002d\\u002d')) if a else ''
def cls(*c): return ' '.join(x for x in c if x)
def p(text, style=None, extra=None):
    a={}; 
    if style: a['className']='is-style-'+style
    if extra: a.update(extra)
    c=cls('is-style-'+style if style else '', 'has-text-align-'+extra['align'] if extra and 'align' in extra else '')
    return f'<!-- wp:paragraph{attrs(a)} -->\n<p{(" class=\""+c+"\"") if c else ""}>{text}</p>\n<!-- /wp:paragraph -->'
def h(text, level=2, style=None):
    a={}
    if level!=2: a['level']=level
    if style: a['className']='is-style-'+style
    return f'<!-- wp:heading{attrs(a)} -->\n<h{level} class="{cls("wp-block-heading", "is-style-"+style if style else "")}">{text}</h{level}>\n<!-- /wp:heading -->'
def btn(label, url, style=None):
    a={'url':url} if False else {}
    if style: a['className']='is-style-'+style
    return f'<!-- wp:button{attrs(a)} -->\n<div class="{cls("wp-block-button","is-style-"+style if style else "")}"><a class="wp-block-button__link wp-element-button" href="{url}">{label}</a></div>\n<!-- /wp:button -->'
def btns(*b): return '<!-- wp:buttons -->\n<div class="wp-block-buttons">'+''.join(b)+'</div>\n<!-- /wp:buttons -->'
def group(inner, style=None, align=None, layout=None, tag=None, extra=None):
    a={}
    if align: a['align']=align
    if style: a['className']='is-style-'+style
    if tag: a['tagName']=tag
    if layout: a['layout']=layout
    if extra: a.update(extra)
    t=tag or 'div'
    return f'<!-- wp:group{attrs(a)} -->\n<{t} class="{cls("wp-block-group", "align"+align if align else "", "is-style-"+style if style else "")}">'+''.join(inner)+f'</{t}>\n<!-- /wp:group -->'
def cols(columns, style=None, align=None):
    a={}
    if align: a['align']=align
    if style: a['className']='is-style-'+style
    inner=''.join('<!-- wp:column -->\n<div class="wp-block-column">'+''.join(c)+'</div>\n<!-- /wp:column -->' for c in columns)
    return f'<!-- wp:columns{attrs(a)} -->\n<div class="{cls("wp-block-columns","align"+align if align else "","is-style-"+style if style else "")}">'+inner+'</div>\n<!-- /wp:columns -->'
def lst(items, style=None, ordered=False):
    a={}
    if ordered: a['ordered']=True
    if style: a['className']='is-style-'+style
    t='ol' if ordered else 'ul'
    li=''.join(f'<!-- wp:list-item -->\n<li>{i}</li>\n<!-- /wp:list-item -->' for i in items)
    return f'<!-- wp:list{attrs(a)} -->\n<{t} class="{cls("wp-block-list","is-style-"+style if style else "")}">'+li+f'</{t}>\n<!-- /wp:list -->'
def details(q, a_text):
    return f'<!-- wp:details {{"className":"is-style-faq"}} -->\n<details class="wp-block-details is-style-faq"><summary>{q}</summary>'+p(a_text)+'</details>\n<!-- /wp:details -->'
def grid(inner, minw=None, align='wide', extra_class=None):
    # a row of cards: Columns share the width evenly and stack on phones
    c = cols([[x] for x in inner], align=align)
    if extra_class:
        c = c.replace('<!-- wp:columns {"align":"wide"} -->\n<div class="wp-block-columns alignwide">', '<!-- wp:columns {"align":"wide","className":"%s"} -->\n<div class="wp-block-columns alignwide %s">' % (extra_class, extra_class), 1)
    return c
IMG="<?php echo esc_url( get_theme_file_uri( 'assets/patterns/placeholder.svg' ) ); ?>"
def image(alt, caption=None, style=None, align=None):
    a={'sizeSlug':'large'}
    if align: a['align']=align
    if style: a['className']='is-style-'+style
    cap=f'<figcaption class="wp-element-caption">{caption}</figcaption>' if caption else ''
    return f'<!-- wp:image{attrs(a)} -->\n<figure class="{cls("wp-block-image","size-large","align"+align if align else "","is-style-"+style if style else "")}"><img src="{IMG}" alt="{alt}"/>{cap}</figure>\n<!-- /wp:image -->'
def gallery(images, style):
    # a gallery of core/image blocks (so the drawn-art placeholders apply); images = [alt, ...], one alt text per photo
    n=''.join(f'<!-- wp:image {{"sizeSlug":"large","linkDestination":"none"}} -->\n<figure class="wp-block-image size-large"><img src="{IMG}" alt="{alt}"/></figure>\n<!-- /wp:image -->' for alt in images)
    return f'<!-- wp:gallery {{"linkTo":"none","className":"is-style-{style}"}} -->\n<figure class="wp-block-gallery has-nested-images columns-default is-cropped is-style-{style}">'+n+'</figure>\n<!-- /wp:gallery -->'
def cover(inner, style=None, dim=70, align='full'):
    a={'url':IMG,'dimRatio':dim}
    if align: a['align']=align
    if style: a['className']='is-style-'+style
    a['layout']={'type':'constrained'}
    c=cls('wp-block-cover','align'+align if align else '','is-style-'+style if style else '')
    return (f'<!-- wp:cover{attrs(a)} -->\n<div class="{c}"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-{dim} has-background-dim"></span>'
            f'<img class="wp-block-cover__image-background" alt="" src="{IMG}" data-object-fit="cover"/><div class="wp-block-cover__inner-container">'+''.join(inner)+'</div></div>\n<!-- /wp:cover -->')
def split(eyebrow, heading, body):
    return group([cols([[p(eyebrow,'eyebrow'), h(heading,2,'aside')], body], style='split', align='wide')], align='wide', style='section')

def pattern(slug, title, desc, cats, content, keywords='', block_types='', inserter=True, width=1360):
    head=f'''<?php
/**
 * Title: {title}
 * Slug: careers-industry/{slug}
 * Categories: {cats}
 * Description: {desc}
 * Keywords: {keywords}
 * Viewport Width: {width}
''' + (f' * Block Types: {block_types}\n' if block_types else '') + (' * Inserter: no\n' if not inserter else '') + ''' */
?>
'''
    with open(os.path.join(OUT, slug+'.php'), 'w', encoding='utf-8', newline='\n') as f: f.write(head+content+'\n')

PH=group([
 '<!-- wp:ci/breadcrumbs /-->',
 p('01 · For everyone','eyebrow'),
 '<!-- wp:post-title {"level":1} /-->',
 p('One or two sentences about what this page is for and who it helps.','lede'),
 '<!-- wp:separator {"className":"is-style-default"} -->\n<hr class="wp-block-separator has-alpha-channel-opacity is-style-default"/>\n<!-- /wp:separator -->' if False else '<!-- wp:separator -->\n<hr class="wp-block-separator has-alpha-channel-opacity"/>\n<!-- /wp:separator -->',
], align='wide')
pattern('page-heading','Page heading','Breadcrumbs, an eyebrow, the page title (big) and an intro, with a rule under it. Start every page with this.','careers-industry',PH,'title, hero, intro, header','core/post-title')

SPLIT=split('2.1','A clear heading',[p('Write a few sentences here. The heading on the left stays pinned while this side scrolls, which keeps long sections easy to follow.','lede'), p('Add paragraphs, lists, buttons, images or any other block on this side.'), btns(btn('A next step','#','solid'))])
pattern('split-section','Section with pinned heading','A two-part section: a label and heading on the left that stay put, and the content on the right.','careers-industry',SPLIT,'split, section, two columns, aside')

TEXTBTN=group([p('Get started','eyebrow',{'align':'center'}), h('Ready when you are',2,'section'), p('A short line about what happens next.','lede',{'align':'center'}), btns(btn('Book career advising','/advising/','hot'), btn('Browse jobs','/jobs/'))], align='wide', style='section')
TEXTBTN=TEXTBTN.replace('<!-- wp:heading {"className":"is-style-section"} -->\n<h2 class="wp-block-heading is-style-section">','<!-- wp:heading {"textAlign":"center","className":"is-style-section"} -->\n<h2 class="wp-block-heading has-text-align-center is-style-section">').replace('<!-- wp:buttons -->\n<div class="wp-block-buttons">','<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->\n<div class="wp-block-buttons">')
pattern('text-with-buttons','Heading, text and buttons','A centered call to action: label, big heading, a line of text and buttons.','careers-industry',TEXTBTN,'cta, call to action, buttons, center')

def card(title, text, label, style='card'):
    return group([h(title,3), p(text,'muted'), btns(btn(label,'#'))], style=style, layout={'type':'flex','orientation':'vertical'})
CARDS=group([p('What you can do','eyebrow'), h('Three ways in',2,'section'), grid([card('Post a role','Share internships and jobs with students and recent graduates.','Post a job'), card('Meet students','Table at a fair or review portfolios at a review night.','See events'), card('Sponsor a studio','Bring a real brief to a design course for a semester.','Start a project')])], align='wide', style='section')
pattern('cards','Cards','A heading and a grid of cards, each with a title, text and a button. Add or remove cards; they wrap to fit.','careers-industry',CARDS,'cards, grid, features, options')

def tile(k, title, text, style='tile'):
    return group([p(k,'eyebrow'), h(title,3), p(text)], style=style, layout={'type':'flex','orientation':'vertical'})
TILES=grid([tile('01','Recruit','Post roles and meet candidates.'), tile('02','Teach','Bring a brief to a studio course.'), tile('03','Mentor','Review portfolios and resumes.'), tile('04','Host','Welcome a class on a field trip.')], extra_class='ci-tiles')
pattern('tiles','Tiles','A ruled grid of tiles: number, title and a line each.','careers-industry',TILES,'tiles, grid, ways')

BAND=group([group([p('For industry partners','eyebrow'), h('Ways to work with our students',2,'section'), p('Every way to work with our students, smallest commitment first.','lede'), btns(btn('Partner with us','/partners/','hot'), btn('Talk to us','/contact/'))], align='wide')], align='full', style='band-navy', layout={'type':'constrained'})
pattern('navy-band','Navy band','A full-width navy band with a label, big heading, text and buttons.','careers-industry',BAND,'band, banner, navy, dark, cta')

FAQ=split('2.6','Questions',[details('Who can apply?','Any School of Art & Design student who has finished their first year.'), details('Does it cost anything?','No. Ask your adviser how credit hours count toward your degree.'), details('How long does it take?','Most students hear back within two weeks.')])
pattern('faq','Questions and answers','A pinned heading beside questions that open to show their answers.','careers-industry',FAQ,'faq, accordion, questions, details')

def fact(v, label, text): return group([p(v,'big-number'), p('<strong>'+label+'</strong>'), p(text,'muted')], style='ruled', layout={'type':'flex','orientation':'vertical'})
FACTS=group([p('At a glance','eyebrow'), grid([fact('3','Credit hours','For a full-time summer internship.'), fact('240','Hours of work','Across the term, paid or unpaid.'), fact('1','Short form','Signed by you and your supervisor.')], minw='200px')], align='wide', style='section')
pattern('facts','Facts and figures','Big numbers with a label and a line each.','careers-industry',FACTS,'stats, numbers, facts, figures')

STEPS=split('2.3','How to apply',[lst(['<strong>Find a position.</strong> Use the job board or your own network.','<strong>Fill in the form.</strong> Your supervisor signs it too.','<strong>Send it in</strong> before your first day.'], 'numbered', True), btns(btn('Download the form','#','solid'))])
pattern('steps','Numbered steps','A pinned heading beside a numbered list of steps.','careers-industry',STEPS,'steps, process, how to, numbered')

ROWS=split('2.4','The details',[lst(['<strong>When</strong> Every spring, in March','<strong>Where</strong> Illini Union Ballroom','<strong>Who</strong> All students and recent graduates','<strong>Cost</strong> Free'], 'rows')])
pattern('rows','Details in rows','Label and value rows under a strong rule, beside a pinned heading.','careers-industry',ROWS,'rows, details, list, definition')

PROMO=cols([[h('Get a second look',3,'card-title'), p('Bring your resume and portfolio to a review night, or book advising.','lede')],[group([p('Next review night','eyebrow'), h('Thursday, 5 pm',3), btns(btn('Book a time','/advising/'))], style='promo', layout={'type':'flex','orientation':'vertical'})]], align='wide')
pattern('promo','Promo box','Text beside an orange box with a date and a button.','careers-industry',PROMO,'promo, highlight, orange, callout')

def tier(name, items, style):
    return group([p('Level','eyebrow'), h(name,3), lst(items,'rows'), btns(btn('Ask about it','/contact/'))], style=style, layout={'type':'flex','orientation':'vertical'})
TIERS=group([p('Partnership levels','eyebrow'), h('Pick your level',2,'section'), grid([tier('Friend',['Post jobs','Table at fairs'],'card'), tier('Studio partner',['Everything in Friend','Sponsor a studio'],'card-orange'), tier('Program partner',['Everything in Studio','Name a scholarship'],'card-navy')], minw='240px')], align='wide', style='section')
pattern('tiers','Tiers','Three cards side by side (plain, orange, navy), each with a list and a button.','careers-industry',TIERS,'tiers, pricing, levels, compare')

IMGTEXT=cols([[image('Describe the image for people who can’t see it','A short caption','framed')],[p('Featured','eyebrow'), h('A project worth seeing',2,'section'), p('Tell the story behind the image in a couple of sentences.','lede'), btns(btn('Read more','#'))]], align='wide')
pattern('image-and-text','Image and text','An image beside a label, heading, text and a button.','careers-industry',IMGTEXT,'image, media, text, feature')

FULLIMG=image('Describe the image for people who can’t see it','A caption for the photo',None,'wide')
pattern('wide-image','Wide image','A wide image with a caption.','careers-industry',FULLIMG,'image, photo, wide, banner')

CALLOUT=group([group([p('Heads up','eyebrow'), p('<strong>Applications close Friday.</strong> Late forms can’t be accepted.')], layout={'type':'flex','orientation':'vertical'}), btns(btn('Apply now','#'))], style='callout', align='wide', layout={'type':'flex','flexWrap':'wrap','justifyContent':'space-between'})
pattern('callout','Callout','A tinted box with a short message and a button.','careers-industry',CALLOUT,'notice, alert, callout, tint')

# whole pages
LANDING=PH+'\n\n'+SPLIT+'\n\n'+CARDS+'\n\n'+FACTS+'\n\n'+BAND
pattern('page-landing','Landing page','A page heading, an introduction, cards, figures and a navy call-to-action band.','careers-industry-pages',LANDING,'page, landing, template','core/post-content')
BASIC=PH+'\n\n'+SPLIT+'\n\n'+FAQ
pattern('page-basic','Simple page','A page heading, one section and questions.','careers-industry-pages',BASIC,'page, basic, template','core/post-content')
# Expo photo patterns
def alts(n): return ['Describe photo %d' % i for i in range(1, n+1)]
HERO=cover([p('Illinois Design Expo','eyebrow'), h('Where design meets industry',2,'display'), p('Saturday, April 18, 2026 · Illini Union','lede'), btns(btn('Register a table','/events/illinois-design-expo/','hot'), btn('Attend the Expo','/events/illinois-design-expo/','light'))], 'photo-hero')
pattern('photo-hero','Photo hero','A full-width photo with a navy overlay, an eyebrow, big heading, date line and two buttons.','careers-industry',HERO,'photo, expo, hero, cover, banner','core/post-content')
STRIP=group([h('Around the Expo',2,'section'), gallery(alts(5),'strip')], align='wide', style='section')
pattern('photo-strip','Photo strip','A heading and a row of five photos that scrolls sideways.','careers-industry',STRIP,'photo, expo, gallery, strip, scroll')
PF=group([cols([[image('Describe the image for people who can’t see it',None,'soft')],[p('42','big-number'), p('<strong>Exhibitors</strong>'), p('87','big-number'), p('<strong>Portfolio reviews</strong>'), p('600','big-number'), p('<strong>Visitors</strong>')]], align='wide')], align='wide', style='section')
pattern('photo-figures','Photo and figures','A photo on one side and three big numbers on the other.','careers-industry',PF,'photo, expo, figures, numbers, stats')
RECAP=group([p('Recap','eyebrow'), h('Last year in photos',2,'section'), gallery(alts(6),'mosaic'), grid([fact('42','Exhibitors','Tabled at the Expo.'), fact('87','Portfolio reviews','Held across the day.'), fact('600','Visitors','Students, faculty and alumni.')])], align='wide', style='section')
pattern('recap','Recap','A heading, a mosaic of six photos and a row of big numbers.','careers-industry',RECAP,'photo, expo, recap, gallery, mosaic, last year')
# the Illinois Design Expo landing page (as Site Content › Convert pages writes it, inc/expo-pages.php): the hero with the
# date and the viewer's status, My Expo (drawn only for people taking part), the Expo menu, the day, the Exhibitors, a part for students, the sign-up, a part for
# partners (each part once for its people and once for signed-out visitors), the attending students (drawn only for
# those allowed to see them), the recap and questions
def feature(s): return '<!-- wp:ci/section {"s":"%s","c":true} /-->' % s
def show(who, inner): return group(inner, align='wide', layout={'type':'constrained'}, extra={'ciShowTo':who})
def fsplit(eyebrow, heading, s): return split(eyebrow, heading, [feature(s)])
def plain_fact(k, v, t): return group([p(k,'eyebrow'), p(v,'big-number'), p(t,'muted')])
EXPO_HEAD=group(['<!-- wp:ci/breadcrumbs /-->', p('Events · Illinois Design Expo','eyebrow'), '<!-- wp:post-title {"level":1} /-->', p('A one-day employer fair and networking event in Chicago for Industrial Design and Graphic Design students, with portfolio reviews during the day and a reception in the evening.','lede')], align='wide')
EXPO_HERO=cover([p('Spring · Chicago','eyebrow'), h('Meet design employers in Chicago',2,'display'), cols([[feature('expo.when')],[feature('expo.status')]]),
  group([plain_fact('Where','Chicago','The venue is announced with the date.'), plain_fact('Employers','20–35','Studios, brands and companies'), plain_fact('Students','ID + GD','Industrial Design and Graphic Design')], style='facts')], 'photo-hero')
EXPO_DAY=split('The day','The day',[lst(['<strong>Employer fair</strong> By day. Employers host tables to meet and recruit students for internships and full-time roles.','<strong>Portfolio reviews</strong> Through the day. Visiting designers review student portfolios and give feedback on the spot.','<strong>Reception</strong> By evening. A relaxed evening of conversation between students, alumni and employers.'],'steps',True)])
EXPO_STUDENTS=[split('Students','Prepare for the Expo',[p('Bring your portfolio and a one-page resume. Sign up below so we know you’re coming.','lede'), lst(['<strong>Portfolio</strong> Tighten it with the guide for your program.','<strong>Feedback first</strong> Get a review before the Expo.','<strong>Work authorization</strong> International students: check your work authorization (CPT or OPT) with Illinois International before you accept a position.'],'rows'), btns(btn('Prep my portfolio','/portfolio/','hot'), btn('Book a review','/events/portfolio-reviews/'))])]
EXPO_PARTNERS=[split('Employers','Meet Illinois design students',[p('Host a table, recruit for internships and full-time roles, and review student portfolios. Space is limited, so register early.','lede'), lst(['<strong>Recruit</strong> Meet Industrial Design and Graphic Design students and recent graduates in one day, through one contact.','<strong>Review</strong> Join the portfolio reviews and see work first-hand.','<strong>Connect</strong> Stay for the evening reception with students and alumni.'],'rows')]), fsplit('Packages','Sponsorship Packages','expo.packages')]
EXPO_FAQ=split('Questions','Good to know',[details('Who can come?','Industrial Design and Graphic Design students, faculty and alumni of the School of Art &amp; Design sign up to attend. Employer and community partners register a table.'), details('Does it cost anything to attend?','No. Attending is free for students, faculty and alumni. Partners choose a Sponsorship Package, and we invoice them after we confirm their table.'), details('Where is it?','In Chicago. The venue, the address and the hours are at the top of this page, and in the email you get when you sign up.')])
EXPO_POSTED=split('Stay posted','Get updates',[p('The date and venue will be announced on this page first. For questions, contact Industry Relations. We reply within three business days.','lede'), btns(btn('Ask about the Expo','/contact/?interest=Career%20fair','solid'))])
EXPO='\n\n'.join([EXPO_HEAD, EXPO_HERO, fsplit('My Expo','Your day','expo.my'), feature('expo.rep'), group([feature('expo.menu')], align='wide'), EXPO_DAY, fsplit('Exhibitors','Who’s coming','expo.exhibitors'),
  show('students',EXPO_STUDENTS), show('signed-out',EXPO_STUDENTS), fsplit('Attend','Sign up to attend','expo.signup'), show('partners',EXPO_PARTNERS), show('signed-out',EXPO_PARTNERS), fsplit('Partners','Register a table','expo.register'),
  fsplit('Students','Who’s attending','expo.attendees'), RECAP, EXPO_FAQ, EXPO_POSTED])
pattern('page-expo','Illinois Design Expo','The Expo landing page: a photo hero with the date and the viewer’s status, My Expo, the Expo menu, the day, the Exhibitors, parts for students and partners, the sign-up, the attending students, a recap and questions.','careers-industry-pages',EXPO,'page, expo, landing, template, photo','core/post-content')
if CHECK:
    def read(d, n):
        with open(os.path.join(d, n), encoding='utf-8', newline='') as f: return f.read() # newline='': a CRLF file differs
    built, kept = set(os.listdir(OUT)), {n for n in os.listdir(DEST) if n.endswith('.php')}
    bad = ['%s: no generator in tools/patterns.py' % n for n in sorted(kept - built)] + ['%s: missing' % n for n in sorted(built - kept)] + ['%s: out of date' % n for n in sorted(built & kept) if read(OUT, n) != read(DEST, n)]
    if bad: sys.exit('Patterns differ from tools/patterns.py:\n  ' + '\n  '.join(bad) + '\nRun: python3 tools/patterns.py (and delete a pattern file it no longer makes)')
    print('Patterns are up to date (%d files).' % len(built))
else:
    print('ok', len(os.listdir(OUT)))
