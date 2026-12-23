from pathlib import Path
from urllib.parse import urlparse, parse_qs

import pytest
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import Select, WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

from test_auth import browser, login, BASE_URL

PHOTO_DIR = Path(r"D:\GP\website-testing")
PRIVATE_DIR = Path(r"D:\GP\selenium-storage\private")

OWNER = "owner.selenium@example.test"


def open_screening(driver):
    login(driver, OWNER)
    driver.get(BASE_URL + "/cek-luka")

    WebDriverWait(driver, 25).until(
        EC.visibility_of_element_located((By.ID, "cek-anabul"))
    )

    Select(driver.find_element(By.ID, "cek-anabul")).select_by_value("1")
    Select(driver.find_element(By.ID, "cek-lokasi")).select_by_value("0")


def click(driver, element):
    driver.execute_script("""
        arguments[0].scrollIntoView({
            behavior: 'instant',
            block: 'center',
            inline: 'center'
        });
    """, element)

    def ready(d):
        if not element.is_displayed() or not element.is_enabled():
            return False

        return d.execute_script("""
            const el = arguments[0];
            const r = el.getBoundingClientRect();
            const x = r.left + r.width / 2;
            const y = r.top + r.height / 2;

            if (x < 0 || y < 0 ||
                x >= window.innerWidth ||
                y >= window.innerHeight) {
                return false;
            }

            const top = document.elementFromPoint(x, y);
            return top === el || el.contains(top);
        """, element)

    try:
        WebDriverWait(driver, 15).until(ready)
        element.click()
    except Exception:
        print(driver.execute_script("""
            const el = arguments[0];
            const r = el.getBoundingClientRect();
            const top = document.elementFromPoint(
                r.left + r.width / 2,
                r.top + r.height / 2
            );

            return {
                target: el.outerHTML.slice(0, 500),
                blocker: top ? top.outerHTML.slice(0, 500) : null,
                viewport: [window.innerWidth, window.innerHeight],
                position: [r.left, r.top, r.width, r.height]
            };
        """, element))
        raise


def set_symptoms(driver):
    for code, value in [("G01", "1"), ("G04", "0.6")]:
        selector = (
            f'button[role="radio"]'
            f'[\\@click="jawaban[\'{code}\'] = {value}"]'
        )

        button = driver.find_element(By.CSS_SELECTOR, selector)
        click(driver, button)

        WebDriverWait(driver, 10).until(
            lambda d: float(
                d.find_element(
                    By.NAME, f"jawaban[{code}]"
                ).get_attribute("value")
            ) == float(value)
        )


def save_screening(driver):
    button = driver.find_element(
        By.CSS_SELECTOR, 'button[name="aksi"][value="simpan"]'
    )

    click(driver, button)

    WebDriverWait(driver, 60).until(
        EC.presence_of_element_located((
            By.CSS_SELECTOR,
            'input[name="skrining_tersimpan_id"]'
        ))
    )

    record_id = driver.find_element(
        By.NAME, "skrining_tersimpan_id"
    ).get_attribute("value")

    assert record_id.isdigit()
    return record_id


def test_SEL03_pemilihan_hewan(browser):
    open_screening(browser)

    selected = Select(
        browser.find_element(By.ID, "cek-anabul")
    ).first_selected_option

    assert "Kucing Selenium" in selected.text
    assert selected.get_attribute("value") == "1"


def test_SEL04_upload_preview(browser):
    open_screening(browser)

    photo = PHOTO_DIR / "01_wound_detected.jpg"
    assert photo.is_file()

    browser.find_element(By.ID, "foto-luka").send_keys(str(photo))

    WebDriverWait(browser, 15).until(
        lambda d: d.execute_script("""
            return [...document.images].some(
                i => i.complete && i.naturalWidth > 0 &&
                /^(blob:|data:image)/.test(i.src)
            );
        """)
    )


def test_SEL05_kuesioner(browser):
    open_screening(browser)
    set_symptoms(browser)

    assert float(browser.find_element(
        By.NAME, "jawaban[G01]"
    ).get_attribute("value")) == 1

    assert float(browser.find_element(
        By.NAME, "jawaban[G04]"
    ).get_attribute("value")) == 0.6


def test_SEL06_SEL07_SEL08_deteksi_ai(browser):
    open_screening(browser)
    set_symptoms(browser)

    before = set(PRIVATE_DIR.rglob("*.jpg"))

    browser.find_element(By.ID, "foto-luka").send_keys(
        str(PHOTO_DIR / "01_wound_detected.jpg")
    )

    record_id = save_screening(browser)

    WebDriverWait(browser, 25).until(
        EC.visibility_of_element_located((
            By.CSS_SELECTOR,
            'svg[aria-label="Area deteksi model YOLO"]'
        ))
    )

    assert "Confidence tertinggi" in browser.find_element(
        By.TAG_NAME, "body"
    ).text

    assert set(PRIVATE_DIR.rglob("*.jpg")) - before, (
        "Foto baru tidak ditemukan di storage testing"
    )

    print(f"Screening ID: {record_id}")


def test_SEL09_tidak_terdeteksi(browser):
    open_screening(browser)
    set_symptoms(browser)

    browser.find_element(By.ID, "foto-luka").send_keys(
        str(PHOTO_DIR / "02_wound_missed.jpg")
    )

    save_screening(browser)

    body = browser.find_element(By.TAG_NAME, "body").text

    assert "Tidak terdeteksi bukan berarti" in body
    urgency = WebDriverWait(browser, 25).until(
        EC.visibility_of_element_located((
            By.ID, "urgensi-tersimpan"
        ))
    )

    assert "Darurat Klinik" in urgency.text



def test_SEL10_SEL11_tanpa_foto_riwayat(browser):
    open_screening(browser)
    set_symptoms(browser)

    record_id = save_screening(browser)
    wait = WebDriverWait(browser, 25)

    wait.until(
        lambda d: "Tidak ada foto yang dianalisis"
        in d.find_element(By.TAG_NAME, "body").text
    )

    urgency = wait.until(
        EC.visibility_of_element_located((
            By.ID, "urgensi-tersimpan"
        ))
    )

    assert "Darurat Klinik" in urgency.text

    def history_link(d):
        for link in d.find_elements(By.TAG_NAME, "a"):
            href = link.get_attribute("href") or ""
            parsed = urlparse(href)
            query = parse_qs(parsed.query)

            if (
                parsed.path.rstrip("/") == "/cek-luka"
                and query.get("muat") == [record_id]
                and "Muat ulang" in (link.get_attribute("textContent") or "")
            ):
                return link

        return False

    link = wait.until(
        history_link,
        message=f"History link for record #{record_id} not found"
    )


    browser.execute_script("""
        arguments[0].scrollIntoView({
            behavior: 'instant',
            block: 'center'
        });
    """, link)

    wait.until(
        lambda d: link.is_displayed(),
        message="History link remains invisible after scrolling"
    )

    click(browser, link)

    wait.until(
        lambda d: parse_qs(
            urlparse(d.current_url).query
        ).get("muat") == [record_id]
    )

    saved = wait.until(
        EC.presence_of_element_located((
            By.NAME, "skrining_tersimpan_id"
        ))
    )

    assert saved.get_attribute("value") == record_id

    print(f"History reload verified: #{record_id}")


def test_SEL17_pembatasan_darurat(browser):
    open_screening(browser)
    set_symptoms(browser)

    button = browser.find_element(
        By.CSS_SELECTOR, 'button[name="aksi"][value="pesan"]'
    )

    WebDriverWait(browser, 15).until(
        lambda d: not button.is_enabled()
    )

    assert "Darurat Klinik" in browser.find_element(
        By.TAG_NAME, "body"
    ).text
