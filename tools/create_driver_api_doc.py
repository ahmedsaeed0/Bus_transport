from docx import Document
from docx.enum.section import WD_SECTION
from docx.enum.table import WD_CELL_VERTICAL_ALIGNMENT, WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor

OUTPUT = r"F:\Bus_transport\DRIVER_APP_API_GUIDE_AR.docx"

TEAL = "16756A"
MAROON = "A31F45"
NAVY = "17324D"
LIGHT = "EAF4F2"
GRAY = "5F6B73"
WHITE = "FFFFFF"
INK = "172126"


def set_cell_shading(cell, fill):
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = tc_pr.find(qn("w:shd"))
    if shd is None:
        shd = OxmlElement("w:shd")
        tc_pr.append(shd)
    shd.set(qn("w:fill"), fill)


def set_cell_margins(cell, top=100, start=120, bottom=100, end=120):
    tc = cell._tc
    tc_pr = tc.get_or_add_tcPr()
    tc_mar = tc_pr.first_child_found_in("w:tcMar")
    if tc_mar is None:
        tc_mar = OxmlElement("w:tcMar")
        tc_pr.append(tc_mar)
    for margin, value in (("top", top), ("start", start), ("bottom", bottom), ("end", end)):
        node = tc_mar.find(qn(f"w:{margin}"))
        if node is None:
            node = OxmlElement(f"w:{margin}")
            tc_mar.append(node)
        node.set(qn("w:w"), str(value))
        node.set(qn("w:type"), "dxa")


def set_repeat_table_header(row):
    tr_pr = row._tr.get_or_add_trPr()
    tbl_header = OxmlElement("w:tblHeader")
    tbl_header.set(qn("w:val"), "true")
    tr_pr.append(tbl_header)


def set_rtl(paragraph, enabled=True):
    p_pr = paragraph._p.get_or_add_pPr()
    bidi = p_pr.find(qn("w:bidi"))
    if bidi is None:
        bidi = OxmlElement("w:bidi")
        p_pr.append(bidi)
    bidi.set(qn("w:val"), "1" if enabled else "0")
    paragraph.alignment = WD_ALIGN_PARAGRAPH.RIGHT if enabled else WD_ALIGN_PARAGRAPH.LEFT


def format_run(run, size=10.5, bold=False, color=INK, font="Arial", rtl=True):
    run.font.name = font
    run._element.get_or_add_rPr().rFonts.set(qn("w:ascii"), font)
    run._element.get_or_add_rPr().rFonts.set(qn("w:hAnsi"), font)
    run._element.get_or_add_rPr().rFonts.set(qn("w:cs"), font)
    run.font.size = Pt(size)
    run.bold = bold
    run.font.color.rgb = RGBColor.from_string(color)
    if rtl:
        rtl_el = OxmlElement("w:rtl")
        rtl_el.set(qn("w:val"), "1")
        run._element.get_or_add_rPr().append(rtl_el)


def add_para(doc, text="", *, size=10.5, bold=False, color=INK, after=5, before=0, rtl=True, align=None):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(before)
    p.paragraph_format.space_after = Pt(after)
    p.paragraph_format.line_spacing = 1.2
    set_rtl(p, rtl)
    if align is not None:
        p.alignment = align
    run = p.add_run(text)
    format_run(run, size=size, bold=bold, color=color, rtl=rtl)
    return p


def add_heading(doc, text, level=1):
    p = doc.add_paragraph(style=f"Heading {level}")
    set_rtl(p, True)
    p.paragraph_format.keep_with_next = True
    p.paragraph_format.space_before = Pt({1: 16, 2: 12, 3: 8}.get(level, 8))
    p.paragraph_format.space_after = Pt({1: 8, 2: 6, 3: 4}.get(level, 4))
    run = p.add_run(text)
    format_run(run, size={1: 16, 2: 13, 3: 11.5}.get(level, 11), bold=True,
               color=TEAL if level < 3 else NAVY)
    return p


def add_bullet(doc, text, level=0):
    p = doc.add_paragraph(style="List Bullet" if level == 0 else "List Bullet 2")
    set_rtl(p, True)
    p.paragraph_format.space_after = Pt(3)
    p.paragraph_format.line_spacing = 1.15
    format_run(p.add_run(text), size=10.3)
    return p


def add_step(doc, number, title, detail):
    p = doc.add_paragraph()
    set_rtl(p, True)
    p.paragraph_format.space_after = Pt(5)
    p.paragraph_format.keep_with_next = False
    format_run(p.add_run(f"{number}. {title}: "), size=10.5, bold=True, color=TEAL)
    format_run(p.add_run(detail), size=10.5)
    return p


def add_code(doc, text):
    p = doc.add_paragraph()
    set_rtl(p, False)
    p.paragraph_format.space_before = Pt(2)
    p.paragraph_format.space_after = Pt(7)
    p.paragraph_format.left_indent = Inches(0.18)
    p.paragraph_format.right_indent = Inches(0.18)
    p_pr = p._p.get_or_add_pPr()
    shd = OxmlElement("w:shd")
    shd.set(qn("w:fill"), "F3F6F7")
    p_pr.append(shd)
    for index, line in enumerate(text.splitlines()):
        if index:
            p.add_run().add_break()
        format_run(p.add_run(line), size=8.7, font="Consolas", color="24323A", rtl=False)
    return p


def add_callout(doc, title, text, color=TEAL):
    table = doc.add_table(rows=1, cols=1)
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = False
    table.columns[0].width = Inches(6.35)
    cell = table.cell(0, 0)
    set_repeat_table_header(table.rows[0])
    cell.width = Inches(6.35)
    set_cell_shading(cell, LIGHT if color == TEAL else "FCEEF2")
    set_cell_margins(cell, 130, 160, 130, 160)
    p = cell.paragraphs[0]
    set_rtl(p, True)
    format_run(p.add_run(title + " — "), size=10.5, bold=True, color=color)
    format_run(p.add_run(text), size=10.2)
    doc.add_paragraph().paragraph_format.space_after = Pt(1)


def add_endpoint_table(doc, rows):
    table = doc.add_table(rows=1, cols=3)
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = False
    widths = [Inches(1.15), Inches(3.05), Inches(2.15)]
    headers = ["الطريقة", "المسار", "الاستخدام"]
    for i, (cell, width, label) in enumerate(zip(table.rows[0].cells, widths, headers)):
        cell.width = width
        set_cell_shading(cell, TEAL)
        set_cell_margins(cell)
        cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
        p = cell.paragraphs[0]
        set_rtl(p, True)
        format_run(p.add_run(label), size=9.5, bold=True, color=WHITE)
    set_repeat_table_header(table.rows[0])
    for method, path, purpose in rows:
        cells = table.add_row().cells
        for cell, width in zip(cells, widths):
            cell.width = width
            set_cell_margins(cell)
            cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
        p0 = cells[0].paragraphs[0]
        set_rtl(p0, False)
        format_run(p0.add_run(method), size=9, bold=True, color=NAVY, font="Consolas", rtl=False)
        p1 = cells[1].paragraphs[0]
        set_rtl(p1, False)
        format_run(p1.add_run(path), size=8.3, font="Consolas", rtl=False)
        p2 = cells[2].paragraphs[0]
        set_rtl(p2, True)
        format_run(p2.add_run(purpose), size=9.2)
    doc.add_paragraph().paragraph_format.space_after = Pt(2)


doc = Document()
section = doc.sections[0]
section.page_width = Inches(8.5)
section.page_height = Inches(11)
section.top_margin = Inches(0.75)
section.bottom_margin = Inches(0.75)
section.left_margin = Inches(0.8)
section.right_margin = Inches(0.8)
section.header_distance = Inches(0.35)
section.footer_distance = Inches(0.35)

styles = doc.styles
normal = styles["Normal"]
normal.font.name = "Arial"
normal._element.rPr.rFonts.set(qn("w:ascii"), "Arial")
normal._element.rPr.rFonts.set(qn("w:hAnsi"), "Arial")
normal._element.rPr.rFonts.set(qn("w:cs"), "Arial")
normal.font.size = Pt(10.5)

header = section.header.paragraphs[0]
set_rtl(header, True)
format_run(header.add_run("دليل تكامل تطبيق السائق | نظام ترحيل الطالبات"), size=8.5, color=GRAY)
footer = section.footer.paragraphs[0]
footer.alignment = WD_ALIGN_PARAGRAPH.CENTER
set_rtl(footer, True)
format_run(footer.add_run("نسخة التسليم للمبرمج — 4 أغسطس 2026"), size=8, color=GRAY)

# Cover
add_para(doc, "دليل تكامل تطبيق السائق", size=25, bold=True, color=NAVY, after=4,
         before=48, align=WD_ALIGN_PARAGRAPH.CENTER)
add_para(doc, "Driver Mobile App API Integration Guide", size=14, bold=True, color=TEAL,
         after=16, rtl=False, align=WD_ALIGN_PARAGRAPH.CENTER)
add_para(doc, "نظام ترحيل الطالبات", size=13, bold=True, color=GRAY,
         after=30, align=WD_ALIGN_PARAGRAPH.CENTER)
add_callout(doc, "النطاق", "هذا المستند خاص بتطبيق السائق فقط. إدارة الجامعات والفروع والطالبات والقبول والدفع تتم من لوحة التحكم وليست ضمن التطبيق.")
add_para(doc, "إصدار API: v1", size=10.5, bold=True, color=NAVY, after=3)
add_para(doc, "Base URL للتطوير المحلي: http://127.0.0.1:9090/api/v1", size=10, rtl=False, after=3)
add_para(doc, "يجب استبدال عنوان التطوير بعنوان الخادم الفعلي قبل نشر التطبيق.", size=10, color=MAROON, after=18)
add_heading(doc, "ملخص التنفيذ", 1)
for item in [
    "الدخول برقم الهاتف ورمز OTP، ثم حفظ Sanctum Bearer Token.",
    "تحميل ملف السائق والمركبة بعد نجاح الدخول.",
    "اختيار اتجاه الرحلة: outbound للذهاب أو return للعودة.",
    "إرسال موقع السائق للحصول على الطالبات مرتبات من الأقرب إلى الأبعد.",
    "عرض المسار من المنزل إلى فرع الجامعة أو بالعكس.",
    "تحديث حالة كل طالبة وإعادة تحميل الرحلة بعد كل تحديث.",
]: add_bullet(doc, item)

doc.add_page_break()
add_heading(doc, "1. قواعد الاتصال والمصادقة", 1)
add_heading(doc, "Headers المطلوبة", 2)
add_code(doc, "Accept: application/json\nContent-Type: application/json\nAuthorization: Bearer {TOKEN}")
add_para(doc, "لا يُرسل Authorization في طلبي request-otp وverify-otp. كل المسارات الأخرى الخاصة بالسائق تتطلب الرمز.")
add_heading(doc, "طلب رمز التحقق", 2)
add_code(doc, "POST /driver/auth/request-otp\n\n{\n  \"phone\": \"0500000000\"\n}")
add_para(doc, "النجاح: HTTP 200 ورسالة OTP sent successfully. الرمز صالح لمدة 10 دقائق. الحد الأقصى 3 طلبات خلال 5 دقائق.")
add_heading(doc, "التحقق والحصول على Token", 2)
add_code(doc, "POST /driver/auth/verify-otp\n\n{\n  \"phone\": \"0500000000\",\n  \"otp\": \"123456\"\n}")
add_code(doc, "{\n  \"message\": \"Phone verified successfully.\",\n  \"token\": \"1|long-sanctum-token\",\n  \"user\": { \"id\": 5, \"name\": \"اسم السائق\", \"phone\": \"0500000000\" }\n}")
add_callout(doc, "مهم", "الرمز 00000 يعمل في بيئة local/testing فقط، ولا يجب اعتماده في تطبيق الإنتاج.", MAROON)
add_heading(doc, "تسجيل الخروج", 2)
add_code(doc, "POST /driver/auth/logout")
add_para(doc, "بعد نجاح الخروج يجب حذف Token وجميع بيانات الجلسة المحلية من الجهاز.")

doc.add_page_break()
add_heading(doc, "2. قائمة المسارات", 1)
add_endpoint_table(doc, [
    ("POST", "/driver/auth/request-otp", "طلب رمز الدخول"),
    ("POST", "/driver/auth/verify-otp", "التحقق واستلام Token"),
    ("POST", "/driver/auth/logout", "إنهاء الجلسة الحالية"),
    ("GET", "/driver/me", "بيانات مستخدم السائق"),
    ("GET", "/driver/vehicle", "المركبة المرتبطة بالسائق"),
    ("GET", "/driver/students", "قائمة الطالبات المتاحات للسائق"),
    ("GET", "/driver/students/nearest", "أقرب الطالبات حسب الموقع"),
    ("GET", "/driver/trips", "القائمة الأساسية للرحلة والمسار"),
    ("POST", "/driver/students/{id}/picked-up", "تم ركوب الطالبة"),
    ("POST", "/driver/students/{id}/arrived-at-university", "وصلت الجامعة"),
    ("POST", "/driver/students/{id}/picked-up-from-university", "ركبت من الجامعة"),
    ("POST", "/driver/students/{id}/dropped-off-home", "وصلت المنزل"),
    ("POST", "/driver/students/{id}/absent", "غياب"),
    ("POST", "/driver/students/{id}/not-found", "تعذر العثور عليها"),
])
add_callout(doc, "السلوك الحالي", "GET /driver/me يعيد سجل المستخدم فقط. لا تعتمد الواجهة على وجود الجامعة أو المركبة داخله؛ استخدم /driver/vehicle للمركبة وبيانات الرحلة للجامعة والفرع.")

add_heading(doc, "3. بيانات السائق والمركبة", 1)
add_heading(doc, "ملف السائق", 2)
add_code(doc, "GET /driver/me\n\n{\n  \"data\": {\n    \"id\": 5,\n    \"name\": \"اسم السائق\",\n    \"phone\": \"0500000000\",\n    \"user_type\": \"driver\"\n  }\n}")
add_heading(doc, "المركبة", 2)
add_code(doc, "GET /driver/vehicle\n\n{\n  \"data\": {\n    \"id\": 2,\n    \"plate_number\": \"ABC-1234\",\n    \"vehicle_type\": \"حافلة\",\n    \"color\": \"أبيض\",\n    \"capacity\": 13,\n    \"status\": \"active\"\n  }\n}")
add_para(doc, "قد تكون data = null إذا لم تُربط مركبة بالسائق. يجب عرض رسالة واضحة بدل انهيار الشاشة.")

doc.add_page_break()
add_heading(doc, "4. تحميل الرحلات والمسار", 1)
add_heading(doc, "الاتجاهات", 2)
add_bullet(doc, "outbound: رحلة الذهاب من منزل الطالبة إلى فرع الجامعة.")
add_bullet(doc, "return: رحلة العودة من فرع الجامعة إلى منزل الطالبة.")
add_heading(doc, "الطلب الأساسي", 2)
add_code(doc, "GET /driver/trips?driver_latitude=24.7136000&driver_longitude=46.6753000&direction=outbound")
add_para(doc, "المعاملات الثلاثة مطلوبة. أسماء الإحداثيات هي driver_latitude وdriver_longitude تحديدًا.")
add_heading(doc, "قواعد ظهور الطالبات", 2)
for item in [
    "driver_id للطالبة يساوي السائق الحالي.",
    "application_status = approved.",
    "payment_status يساوي paid أو deferred.",
    "حالة السائق active.",
    "الخدمة outbound أو round_trip في الذهاب، وreturn أو round_trip في العودة.",
]: add_bullet(doc, item)
add_heading(doc, "استجابة الرحلة", 2)
add_code(doc, "{\n  \"summary\": {\n    \"direction\": \"outbound\",\n    \"students_count\": 1\n  },\n  \"data\": [\n    {\n      \"id\": 10,\n      \"name\": \"اسم الطالبة\",\n      \"phone\": \"0501111111\",\n      \"university\": \"اسم الجامعة\",\n      \"branch\": \"الفرع الرئيسي\",\n      \"service_type\": \"round_trip\",\n      \"payment_status\": \"deferred\",\n      \"distance_km\": 2.45,\n      \"route\": {\n        \"direction\": \"outbound\",\n        \"from\": {\"type\": \"home\", \"latitude\": 24.71, \"longitude\": 46.67},\n        \"to\": {\"type\": \"university\", \"latitude\": 24.84, \"longitude\": 46.72}\n      },\n      \"current_trip_status\": null\n    }\n  ]\n}")
add_callout(doc, "إحداثيات الفرع", "مسار العودة يبدأ من إحداثيات فرع الجامعة. يجب ألا يُنشر التطبيق قبل إدخال موقع دقيق لكل فرع مستخدم، وإلا قد تكون نقطة الجامعة null أو غير صحيحة.", MAROON)

doc.add_page_break()
add_heading(doc, "5. تحديث حالات الرحلة", 1)
add_para(doc, "أرسل direction دائمًا حتى لو كان الخادم يستطيع استنتاجه من بعض المسارات. notes اختيارية.")
add_code(doc, "{\n  \"direction\": \"outbound\",\n  \"notes\": \"ملاحظة اختيارية\"\n}")
add_heading(doc, "حالات الذهاب", 2)
add_endpoint_table(doc, [
    ("POST", "/driver/students/{id}/picked-up", "تم ركوب الطالبة"),
    ("POST", "/driver/students/{id}/arrived-at-university", "تم الوصول للجامعة"),
])
add_heading(doc, "حالات العودة", 2)
add_endpoint_table(doc, [
    ("POST", "/driver/students/{id}/picked-up-from-university", "تم الركوب من الجامعة"),
    ("POST", "/driver/students/{id}/dropped-off-home", "تم الوصول للمنزل"),
])
add_heading(doc, "الحالات الاستثنائية", 2)
add_endpoint_table(doc, [
    ("POST", "/driver/students/{id}/absent", "الطالبة غائبة"),
    ("POST", "/driver/students/{id}/not-found", "تعذر العثور على الطالبة"),
])
add_code(doc, "{ \"message\": \"Trip status updated.\" }")
add_para(doc, "يُحفظ سجل واحد لكل طالبة + تاريخ + اتجاه. تكرار الطلب في نفس اليوم والاتجاه يحدّث السجل بدل إنشاء نسخة أخرى.")

add_heading(doc, "6. سير العمل المقترح داخل التطبيق", 1)
steps = [
    ("بدء التطبيق", "إذا كان Token موجودًا جرّب /driver/me، وإلا افتح شاشة الهاتف."),
    ("الدخول", "request-otp ثم verify-otp وحفظ Token بصورة آمنة."),
    ("التهيئة", "استدعاء /driver/me و/driver/vehicle بالتوازي."),
    ("اختيار الاتجاه", "زر واضح للذهاب وزر للعودة، مع حفظ الاتجاه النشط."),
    ("صلاحية الموقع", "اطلب GPS وأرسل موقع السائق إلى /driver/trips."),
    ("عرض الرحلة", "اعرض العدد، القائمة المرتبة، المسافة، الهاتف، والحالة الحالية."),
    ("عرض الخريطة", "ارسم route.from وroute.to لكل طالبة أو افتح تطبيق الخرائط الخارجي."),
    ("تحديث الحالة", "أرسل endpoint المناسب ثم أعد تحميل /driver/trips فورًا."),
    ("الانتهاء", "اسمح بتغيير الاتجاه أو تحديث الموقع بالسحب للتحديث."),
    ("الخروج", "استدعاء logout ثم مسح Token محليًا حتى لو فشل الاتصال."),
]
for i, (title, detail) in enumerate(steps, 1): add_step(doc, i, title, detail)

doc.add_page_break()
add_heading(doc, "7. الأخطاء التي يجب التعامل معها", 1)
add_endpoint_table(doc, [
    ("401", "Unauthenticated", "Token مفقود أو منتهي؛ العودة للدخول"),
    ("403", "Driver inactive / student unavailable", "منع الإجراء وعرض رسالة عربية"),
    ("404", "Driver account not found", "الحساب أو البيانات غير موجودة"),
    ("422", "Validation / expired OTP", "عرض أخطاء المدخلات أو إعادة OTP"),
    ("429", "Too many attempts", "إيقاف المحاولة مؤقتًا مع عداد"),
    ("500", "Server error", "رسالة عامة مع إمكانية إعادة المحاولة"),
])
add_para(doc, "لا تعرض رسالة الخادم الإنجليزية مباشرة للمستخدم النهائي؛ حوّلها إلى رسالة عربية، وسجّل النص الأصلي لأغراض التشخيص.")
add_heading(doc, "سياسة إعادة المحاولة", 2)
add_bullet(doc, "GET requests: يمكن إعادة المحاولة بعد فشل الشبكة مع تأخير تدريجي.")
add_bullet(doc, "تحديث الحالة: لا تكرر تلقائيًا بلا ضابط؛ إذا لم يصل رد، أعد تحميل الرحلة أولًا لمعرفة current_trip_status.")
add_bullet(doc, "OTP: احترم 429 ولا تنشئ حلقة طلبات متكررة.")

add_heading(doc, "8. قائمة تحقق قبل التسليم", 1)
checks = [
    "تم استبدال Base URL بعنوان الخادم الفعلي واستخدام HTTPS.",
    "Token محفوظ في مخزن آمن وليس نصًا عاديًا.",
    "التطبيق يرسل Accept: application/json في كل الطلبات.",
    "تم اختبار driver_latitude وdriver_longitude بأسماء صحيحة.",
    "تم اختبار الذهاب والعودة وخدمة round_trip.",
    "تم اختبار paid وdeferred، والتأكد أن unpaid لا يظهر.",
    "جميع فروع الجامعات المستخدمة تحتوي على latitude وlongitude صحيحتين.",
    "تم التعامل مع مركبة null وقائمة رحلة فارغة.",
    "تم اختبار انقطاع الإنترنت أثناء تحديث الحالة.",
    "تم اختبار 401 و403 و404 و422 و429.",
    "تم حذف OTP المحلي 00000 من أي إعداد إنتاجي في التطبيق.",
]
for item in checks: add_bullet(doc, "☐ " + item)

add_heading(doc, "9. ملفات التسليم المساندة", 1)
add_bullet(doc, "DRIVER_APP_API.md — المرجع النصي التفصيلي داخل المشروع.")
add_bullet(doc, "driver_app_postman_collection.json — مجموعة Postman للاختبار اليدوي.")
add_bullet(doc, "Base route: /api/v1 — جميع المسارات المذكورة تضاف بعد هذا الجزء.")
add_callout(doc, "مرجع نهائي", "عند وجود اختلاف بين هذا المستند واستجابة الخادم، تُعتمد استجابة بيئة الاختبار الحالية ويُحدّث المستند قبل إصدار التطبيق.")

doc.core_properties.title = "دليل تكامل API لتطبيق السائق"
doc.core_properties.subject = "Driver Mobile App API Integration"
doc.core_properties.author = "Bus Transport Project"
doc.core_properties.keywords = "API, Driver, Laravel, Sanctum, Transport"
doc.save(OUTPUT)
print(OUTPUT)
