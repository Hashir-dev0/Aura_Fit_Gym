<section class="section contact-section" id="contact">
  <div class="container">
    <div class="section__header reveal">
      <span class="section__eyebrow">We're Here For You</span>
      <h2 class="section__title">GET IN <span class="text-accent">TOUCH</span></h2>
      <p class="section__desc">Questions about AI plans, memberships, or partnerships? Reach out — our team typically responds within 24 hours.</p>
    </div>

    <div class="contact-trust reveal">
      <div class="contact-trust__item">
        <?= icon('clock', 22) ?>
        <span><strong>24h</strong> avg. response</span>
      </div>
      <div class="contact-trust__item">
        <?= icon('shield', 22) ?>
        <span><strong>Secure</strong> messaging</span>
      </div>
      <div class="contact-trust__item">
        <?= icon('phone', 22) ?>
        <span><strong>Free</strong> facility tours</span>
      </div>
    </div>

    <div class="contact-grid">
      <aside class="contact-info reveal">
        <div class="contact-map">
          <iframe
            title="AuraFit gym location map"
            src="https://www.openstreetmap.org/export/embed.html?bbox=-74.008%2C40.748%2C-73.998%2C40.758&amp;layer=mapnik&amp;marker=40.753%2C-74.003"
            loading="lazy"
            referrerpolicy="no-referrer-when-downgrade"
          ></iframe>
          <a href="https://www.google.com/maps/search/?api=1&amp;query=123+Fitness+Avenue+New+York+NY+10001" class="contact-map__link" target="_blank" rel="noopener noreferrer">
            Get Directions <?= icon('arrow-right', 14) ?>
          </a>
        </div>

        <div class="contact-info__card contact-info__card--glow">
          <h3><?= icon('map-pin', 20, 'contact-info__heading-icon') ?> Visit AuraFit</h3>
          <p class="contact-info__item">
            <span class="contact-info__label">Address</span>
            123 Fitness Avenue, Downtown<br>New York, NY 10001
          </p>
          <p class="contact-info__item">
            <span class="contact-info__label">Hours</span>
            Mon – Fri: 5:00 AM – 11:00 PM<br>
            Sat – Sun: 6:00 AM – 9:00 PM
          </p>
        </div>

        <div class="contact-info__card">
          <h3><?= icon('phone', 20, 'contact-info__heading-icon') ?> Contact Direct</h3>
          <a href="tel:+15551234567" class="contact-info__link">+1 (555) 123-4567</a>
          <a href="mailto:hello@aurafit.com" class="contact-info__link">hello@aurafit.com</a>
          <a href="mailto:support@aurafit.com" class="contact-info__link">support@aurafit.com</a>
        </div>

        <div class="contact-faq">
          <h3>Common Questions</h3>
          <details class="contact-faq__item">
            <summary>How do I start with the AI fitness plan?</summary>
            <p>Register for a free account, complete onboarding with your metrics and goals, and your personalized plan appears on your dashboard within minutes.</p>
          </details>
          <details class="contact-faq__item">
            <summary>Can I book a trainer before joining?</summary>
            <p>Yes. Use the form or call us to schedule a complimentary consultation and facility tour — no membership required.</p>
          </details>
          <details class="contact-faq__item">
            <summary>Do you offer corporate wellness?</summary>
            <p>We partner with companies for group rates, on-site assessments, and team challenges. Select Partnership in the form subject line.</p>
          </details>
        </div>

        <div class="contact-social">
          <span>Follow us</span>
          <div class="contact-social__links">
            <a href="#" aria-label="Instagram" class="contact-social__btn"><?= icon('share', 18) ?></a>
            <a href="#" aria-label="Facebook" class="contact-social__btn"><?= icon('contact', 18) ?></a>
            <a href="#" aria-label="YouTube" class="contact-social__btn"><?= icon('leaderboard', 18) ?></a>
            <a href="#" aria-label="Email newsletter" class="contact-social__btn"><?= icon('mail', 18) ?></a>
          </div>
        </div>
      </aside>

      <div class="contact-form-panel reveal">
        <div class="contact-form-panel__header">
          <h3>Send Us a Message</h3>
          <p>Fill out the form and we'll get back to you shortly.</p>
        </div>
        <form class="contact-form contact-form--enhanced" action="contact.php" method="POST">
          <div class="contact-form__row">
            <div class="contact-field">
              <label for="contactName">Full Name</label>
              <input type="text" id="contactName" name="name" placeholder="John Doe" required>
            </div>
            <div class="contact-field">
              <label for="contactEmail">Email Address</label>
              <input type="email" id="contactEmail" name="email" placeholder="you@email.com" required>
            </div>
          </div>
          <div class="contact-form__row">
            <div class="contact-field">
              <label for="contactPhone">Phone <span class="optional">(optional)</span></label>
              <input type="tel" id="contactPhone" name="phone" placeholder="+1 (555) 000-0000">
            </div>
            <div class="contact-field">
              <label for="contactSubject">Subject</label>
              <select id="contactSubject" name="subject" required>
                <option value="General Inquiry">General Inquiry</option>
                <option value="Membership">Membership</option>
                <option value="AI Plan Support">AI Plan Support</option>
                <option value="Personal Training">Personal Training</option>
                <option value="Partnership">Partnership</option>
              </select>
            </div>
          </div>
          <div class="contact-field">
            <div class="contact-field__label-row">
              <label for="contactMessage">Your Message</label>
              <span class="contact-field__count" id="messageCount">0 / 500</span>
            </div>
            <textarea id="contactMessage" name="message" rows="5" maxlength="500" placeholder="Tell us how we can help you achieve your fitness goals…" required></textarea>
          </div>
          <button type="submit" class="btn btn--primary btn--block contact-form__submit">
            Send Message <?= icon('send', 18) ?>
          </button>
          <p class="contact-form__note">By submitting, you agree to be contacted by AuraFit regarding your inquiry.</p>
        </form>
      </div>
    </div>
  </div>
</section>
