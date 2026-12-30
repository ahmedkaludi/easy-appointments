=== Easy Appointments ===
Contributors: easyappointments
Donate link: https://easy-appointments.com/
Tags: appointment, appointments, Booking, calendar, reservation
Requires at least: 5.0
Tested up to: 7.2
Requires PHP: 5.3
Stable tag: 4.0.8.1
License: GPLv2
License URI: http://www.gnu.org/licenses/gpl-2.0.html

The easiest free WordPress booking plugin. Create beautiful appointment booking forms with flexible scheduling and email notifications.

== Description ==
**Easy Appointments** lets you add a fully-featured booking system to any WordPress site — in minutes. Whether you run a salon, clinic, law firm, gym, or tutoring business, your customers book online while you stay in control of your calendar.

Over **10,000+ active sites** trust Easy Appointments to handle their bookings every day.

== Perfect for ==

* 💇 **Beauty & wellness** — salons, spas, massage therapists, barbers  
* 🏥 **Health & medical** — doctors, dentists, physiotherapists, therapists  
* ⚖️ **Professional services** — lawyers, accountants, consultants  
* 🏋️ **Fitness & coaching** — personal trainers, yoga instructors, tutors  
* 🔧 **Trades & home services** — mechanics, cleaners, plumbers  
* 🏨 **Hospitality & leisure** — escape rooms, photography studios, event venues

= Live Demo =
<a href="https://easy-appointments.com/responsive-single-column-layout/">**Responsive Appointment form**</a><br>
<a href="https://easy-appointments.com/responsive-two-columns/">**Responsive Appointment form - two column layout**</a><br>
<a href="https://easy-appointments.com/full-calendar/">**Full calendar NEW**</a><br>
<a href="https://easy-appointments.com/demo-standard-single-column-layout/">**Standard Appointment form**</a><br>

= Doc =
<a href="https://easy-appointments.com/documentation/">Documentation</a>

== Everything you need to run your bookings ==

📅 **Flexible scheduling, your way**  
Set your availability exactly how you need it — multiple locations, multiple staff, multiple services, all with independent time slots. Supports even the most complex schedules without writing a line of code.

📧 **Automatic email notifications**  
Customers get instant booking confirmations. Staff get notified.  
You can customise every email template, trigger reminders, and let customers confirm or cancel via a link — no chasing required.

📱 **Booking forms that look great everywhere**  
Responsive single or two-column layouts that work on mobile, tablet, and desktop. Embed anywhere with a simple shortcode.

🛠️ **Build the form you need**  
Add custom fields, require information, set up Google reCAPTCHA to block spam, and drag-and-drop your fields into any order.

🌍 **Works in any language**  
Translated into 10+ languages. Date picker localised for 77 locales. Full translation support for your custom labels.

📊 **Reports & exports**  
View your booking calendar at a glance and export appointments to CSV for use in Excel, Google Sheets, or your CRM.
= More Features =

* Multiple **Locations**
* Multiple **Services**
* Multiple **Workers**
    - Create dedicated calendar for one location / service / worker
* Create time slots by connecting location – service – worker and date/time
    - Multiple time slots
    - Fine granular option for creating even most complex time table
    - **Bulk connections builder**
* **Extremely flexible time table**
* **Email notifications :**
    - Send email notification to customer on creation and update of appointment
    - Send email notification to predefined list of admin users
    - Send email notification to employee
    - Custom content and subject
    - Custom admin email
    - Confirm booking via link provided inside email
    - Cancel booking via link provided inside email
    - HTML content via WYSIWYG editor
    - Custom emails for different status of appointments : pending, reservation, canceled, confirmed
    - Include any information from booking inside email content even from custom fields
* **Single Column Responsive Bootstrap Layout** for Appointment form
* **Two Column Responsive Bootstrap layout**
* **Custom form fields :**
    - **Create your own custom form fields in a few clicks**
    - textarea
    - select
    - input
    - Make fields required
    - Drag and drop order
    - Google reCAPTCHA v2
    - Google reCAPTCHA v3 **NEW**
    - **NEW** use current logged in user data sa default value for custom field.
* **Internationalization** - support for translations (you can create your own translation <a href="https://easy-appointments.com/documentation/#translate">>> tutorial <<</a>)
    - German translation (thanks to Matthias)
    - Romanian translation (thanks to Vlad)
    - Polish translation (thanks to <a href="mailto:maciej@bauza.pl" target="_blank">Maciej Bauza</a>)
    - Finnish translation thanks to Maija
    - Portuguese translation thanks to Antonio
    - Portuguese Brazil translation thanks to seniweb
* Labels
    - Hide price
    - Add custom currency
    - Set currency before/after price
    - Custom style
* Localization of **datepicker for 77 different languages** (day of week, months)
* Reports
    - Time table overview
    - **Export to CSV (for Calc, Excel...)**

== 🚀 Need more power? Upgrade to Easy Appointments Pro ==

The Pro extension unlocks everything serious businesses need:

* **Google Calendar sync** — 2-way sync so your team always sees the full picture  
* **SMS & WhatsApp notifications** — reduce no-shows with automated reminders via Twilio  
* **Online payments** — collect deposits or full payment via Stripe, PayPal, or WooCommerce at booking  
* **AI Booking Assistant** — let customers book via a conversational chat widget  
* **iCalendar feeds** — sync with Apple Calendar, Outlook, and any .ics-compatible app  
* **Room & resource booking** — book meeting rooms, equipment, or any shared resource  

👉 **[See Pro plans and pricing →](https://easy-appointments.com/)**

For more info follow the link for <a href="https://easy-appointments.com/#extension">Extension plugin</a>

= HomePage =
<a href="https://easy-appointments.com/">easy-appointments.com</a>

== Installation ==

= Install process is quite simple : =

– After getting plugin ZIP file log onto WP admin page.
– Open Plugins >> Add new.
– Click on “Upload plugin” beside top heading.
– Drag and drop plugin zip file.

There is a really good non-official step-by-step video tutorial on https://www.youtube.com/watch?v=H7Hj4jfMDik

= Shortcode =
In order to have Appointments form in your Page or Post insert following shortcode
<code>
[ea_bootstrap]
</code>

Options :

width : default value 400px
scroll_off : default value off
layout_cols : default value 1

<a href="https://easy-appointments.com/documentation/#bootstrap">all available shortcode options</a>

example : [ea_bootstrap width="800px" scroll_off="true" layout_cols="2"]

== Frequently Asked Questions ==

= Is Easy Appointments free? =
Yes — the core plugin is 100% free and includes everything you need to start accepting bookings. Pro extensions are available for teams that need Google Calendar sync, SMS reminders, and online payments.

= Do customers need a WordPress account to book? =
No. Customers book through the public-facing form without needing to register or log in.

= Will it work with my theme? =
Yes. Easy Appointments uses a responsive Bootstrap layout that adapts to any WordPress theme. You can also apply custom CSS to match your branding.

= How to set custom cron task for clearing reserved slots =
Create cron task on your host that have this link : `wget -q -O - <STIE_URL>/?_ea-action=clear_reservations > /dev/null 2>&1` . This will delete all reservations older than 6min.

= How to translate labels = 

Form labels can change in settings page but if you want to translate rest of it you need to create translation file. Here is video tutorial for that : <a href="https://www.youtube.com/watch?v=yOnta9_Ysno"> Screencast </a>

= How to hide service / location / worker in front end part of form? =

To do this you must create one location / worker or service and set Name that starts with underscore. For example : *_dummy*, *_location*...

= In admin panel all pages from plugin are blank? =

You have probably turned on option in PHP called asp_tags, you need to turn it off in order to plugin work properly.

= I can't edit or delete any settings? =

Your hosting is probably blocking HTTP PUT and DELETE method. You must mark option called 'Compatibility mode' in settings.

= How to set multiple slots for one combination of location, service, worker? =

To add more slots per (location, service, worker) combination just clone the existing one. For two slots you need to
have that connection twice.

= How to insert Easy Appointments widget on Page/Post? =

Place following shortcode into your Page/Post content:

<code>
[ea_bootstrap]
</code>

For bootstrap there are options :
width : default value 400px
scroll_off : default value off
layout_cols : default value 1

<a href="https://easy-appointments.com/documentation/#bootstrap">all available shortcode options</a>

Example :
`[ea_bootstrap width="800px" scroll_off="true" layout_cols="2"]`

= How to set form in two columns? =

You can set bootstrap form in two columns with `layout_cols` option. Example :

<code>
[ea_bootstrap width="800px" scroll_off="true" layout_cols="2"]
</code>

= How to create calendar only for one worker / service / location =
If you want to have separate calendars base on worker for example. You can do that by setting default worker inside short code.
`[ea_bootstrap worker="1"]`
Value is worker #id number. Examples :

`[ea_bootstrap worker="1"]`
`[ea_bootstrap worker="1" location="1"]`
`[ea_bootstrap worker="1" location="1" service="1"]`

Note: you can have only one calendar on one page.

== External services ==

FullCalendar

This plugin uses the FullCalendar JavaScript library to display interactive calendars and events within the plugin interface.
FullCalendar itself does not collect or transmit personal data. All calendar data is generated and managed locally within the plugin or retrieved from configured services such as Google Calendar.

This service is provided by FullCalendar LLC
Terms of use and Policy : https://fullcalendar.io/license

== Screenshots ==

1. Responsive front end two column `[ea_bootstrap layout_cols="2"]` - part1
2. Responsive front end two column `[ea_bootstrap layout_cols="2"]` - part2
3. Responsive front end shortcode `[ea_bootstrap]` - part1
4. Responsive front end shortcode `[ea_bootstrap]` - part2
5. Standard front end form for Appointment `[ea_standard]`
6. Full Calendar short code
7. Admin panel - Appointments list
8. Admin panel - Settings Location. Define your Locations
9. Admin panel - Settings Services. Define your Services
10. Admin panel - Settings Workers. Define your Workers
11. Admin panel - Settings Connection. Set single combination for location, service, worker
12. Admin panel - Settings - Bulk connection creation
13. Admin panel - Settings - Customize General
14. Admin panel - Settings - Customize - Email notifications / templates
15. Admin panel - Settings - Customize - Custom labels
16. Admin panel - Settings - Customize - Date & Time format
17. Admin panel - Settings - Customize - Custom fields
18. Admin panel - Settings - Customize - Google Captcha
19. Admin panel - Settings - Customize - Custom styles and redirects
20. Admin panel - Settings - Customize - GDPR
21. Admin panel - Settings - Customize - Money format
22. Admin panel - Tools page
23. Admin panel - Report
24. Admin panel - Report - Time table overview
25. Admin panel - Report - Export page

== Changelog ==

= 4.0.8.1 (2026-12-30)
* Fixed Stored XSS vulnerability in the Classic Customers screen (CVE-2026-137120, reported by duy.thai / Wordfence) and escaped related admin/frontend outputs
* Fixed Public booking `end_date` validation and busy-slot handling so client input cannot bypass slot capacity or block schedules (reported by alkaariendra)
* Fixed Admin AJAX nonce enforcement (`nonce.off` bypass) and customer data update sanitization/authorization
* Fixed Console `TypeError` on the Classic Customers screen and missing `jquery-ui.css` asset 404 errors

= 4.0.8 (2026-12-28)
* Added Enable/disable toggle for services in New UI (hides disabled services from frontend booking) #119
* Added Send Test Email feature in Settings → Notifications #415
* Added Linked connections count and pre-delete warnings for Services, Locations, and Employees in New UI #411 #414
* Added Per-page selector and total record count across all New UI lists #410 #413
* Added Drag-and-drop service ordering (sequence) in New UI Services list #409
* Added Time format option for FullCalendar #47
* Added Additional FullCalendar formatting options and Publish page documentation #72
* Added Loading indicator when booking form is submitted #56
* Added Translation support for FullCalendar shortcode #64
* Improved Security hardening and Plugin Check compliance #416
* Fixed Cancel link in FullCalendar popup opening in a new tab and redirecting to the home page #397
* Fixed FullCalendar UI and related modal popup issues in New UI #408
* Fixed Wrong/fuzzy Finnish translations (fi and fi_FI) #401

= 4.0.7 (2026-12-11)
* Added File custom field upload option #58
* Added Customer feedback rating and comments after booking completion #115
* Added Duration-only calendar display bounded by active connection dates #141
* Added Option to book multiple services consecutively in a single booking #266
* Added Role-based Full Calendar appointment visibility settings for Editor, Subscriber, and other roles #372
* Added Connection Expiration Email Alerts setting in Classic UI #373
* Improved Code quality, Plugin Check compliance, and security hardening #385
* Improved String translations and localization coverage #382 #384
* Fixed Multiple partial vacation slots remaining visible while booking #402
* Fixed Booking form restoring previous user's saved data after logging in as another user #395
* Fixed Last slot of the day (ending at midnight) not offered since 4.0 #394
* Fixed Editing appointments with expired connections failing silently and temporarily clearing customer details #392
* Fixed Regression in 4.0.6 where Cancel Appointment button failed with HTTP 403 due to nonce mismatch #391
* Fixed Cancel button hidden/broken in Classic UI booking form #390
* Fixed Cross-UI redirects showing access denied messages when switching between Classic and New UI URLs #389
* Fixed WordPress database error "Can't create table" on repeated install/upgrade runs #387
* Fixed Customer list pagination rendering unlimited pages at the bottom #386
* Fixed Personal information default form fields not appearing properly #383
* Fixed Regression in 4.0.4 where previously issued legacy cancellation links became invalid #371
* Tested up to WordPress 7.2

= 4.0.6 (2026-11-24)
* Added Abandoned email template – Not able to create/used to used canceled #376
* Added Black Friday / Cyber Monday promotional banner #380
* Fixed Admin and Worker Email Notifications Not Triggered for Pending Bookings in Easy Appointments v4.0.5 #378
* Fixed Appointments auto canceling #379

= 4.0.5 (2026-11-12)
* Added support for syncing Google Calendar appointment time updates to EA #310
* Added Visual Availability/Occupancy Indicator to Calendar Days #349
* Added Use AI to auto select the color scheme of the form #318
* Added different cancellation deadlines for different connection #350
* Added admin day schedule view with free slots and booking status color coding
 #283
* Fixed Regression in 4.0.3: changing appointment status to “Canceled” via Edit does not fully process the cancellation #368
* Fixed Abandoned email not going out in newest version #370
* Fixed Improve Publish page #314
* Fixed Duplicate easyapp_hourly_event Cron Events Accumulating on Every Request #374

= 4.0.4 (2026-10-21)
* Added worker wise sync for outlook calendar #357
* Added Feature Request: Add a Button to Delete All Expired Appointments #364
* Fixed "Appointment not found" issue when booking slot. #367
* Fixed eCAPTCHA keys are not saved in the new UI (v4.0.2.2) #359
* Fixed Vacation & Appointment page ignores User Access permissions and requires manage_options #360
* Fixed Stripe card value not able to enter in stripe payment #361
* Fixed Pagination page are not proper number showing to n number of page #363
* Fixed Few translation issue #362
* Fixed PHP 8.4 Deprecation Warnings in CSV Exports and REST API #365
* Fixed Security issue: Insecure Direct Object Reference / Authorization Bypass Through User-Controlled Key reported to us by Kuba #366.

= 4.0.3 (2026-10-05)
* Added an option to set sequence of services in booking form #331
* Added Colors and font management for booking form #317
* Added Booking form design selector #316
* Added Auto-set minimum connection duration based on service duration #351
* Added Add option to delete bulk connections with date filter #353
* Fixed Connection(s) Expiring / Expired Email – Login Link Broken #341
* Fixed 4.0.2.2 breaks previously issued cancellation links – “Invalid token” after upgrade #348
* Fixed Appointment created timestamp appears inconsistent with actual booking time #352
* Fixed Import issue in old ui with large file #354
* Fixed Timezone Offset Bug in EALogic: gmdate() Causes +5:30 Shift for Asia/Kolkata #356

See changelog.txt for earlier release notes.
