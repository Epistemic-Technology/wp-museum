import apiFetch from "@wordpress/api-fetch";

import { useState, useEffect } from "@wordpress/element";

import { Button } from "@wordpress/components";

import { __ } from "@wordpress/i18n";

import { baseRestPath } from "../../../javascript/util";

import type { AdminOptions } from "../../../types";

type BooleanAdminOptionKey =
  | "wpm_clear_data_on_uninstall"
  | "wpm_oai_pmh_enabled"
  | "wpm_show_post_status"
  | "wpm_collection_override_taxonomy";

const GeneralOptions = () => {
  const [siteOptions, updateSiteOptions] = useState<Partial<AdminOptions>>({});

  const [saveStatus, setSaveStatus] = useState("");

  const {
    wpm_clear_data_on_uninstall,
    wpm_oai_pmh_enabled,
    wpm_show_post_status,
    wpm_collection_override_taxonomy,
  } = siteOptions;

  useEffect(() => {
    refreshSiteOptions();
  }, []);

  const refreshSiteOptions = () => {
    apiFetch<AdminOptions>({ path: `${baseRestPath}/admin_options` }).then(
      (response) => {
        updateSiteOptions(response);
        return response;
      },
    );
  };

  const doSave = () => {
    setSaveStatus("");
    apiFetch({
      path: `${baseRestPath}/admin_options`,
      method: "POST",
      data: siteOptions,
    }).then(
      () => setSaveStatus(__("Settings saved.", "wp-museum")),
      (error: Error) => setSaveStatus(error.message),
    );
  };

  const updateOption = (option: BooleanAdminOptionKey, newValue: boolean) => {
    const updatedOptions = Object.assign({}, siteOptions);
    updatedOptions[option] = newValue;
    updateSiteOptions(updatedOptions);
  };

  return (
    <div className="museum-admin-main">
      <div className="admin-header">
        <h1>General Settings</h1>
        <p>
          Configure general plugin behavior and settings that affect how the
          Museum for WordPress plugin operates on your site.
        </p>
      </div>

      {siteOptions && (
        <>
          <div className="options-list">
            <div className="option-item">
              <label className="checkbox-label">
                <input
                  type="checkbox"
                  name="wpm_oai_pmh_enabled"
                  checked={!!wpm_oai_pmh_enabled}
                  onChange={(e) =>
                    updateOption("wpm_oai_pmh_enabled", e.target.checked)
                  }
                />
                <span className="label-text">
                  {__(
                    "Publish an OAI-PMH feed of published objects, for libraries and aggregators to harvest. The feed includes the site's administration email address, as the protocol requires.",
                    "wp-museum",
                  )}
                </span>
              </label>
            </div>

            <div className="option-item">
              <label className="checkbox-label">
                <input
                  type="checkbox"
                  name="wpm_clear_data_on_uninstall"
                  checked={!!wpm_clear_data_on_uninstall}
                  onChange={(e) =>
                    updateOption("wpm_clear_data_on_uninstall", e.target.checked)
                  }
                />
                <span className="label-text">
                  {__("Delete all museum data on uninstall", 'wp-museum')}
                </span>
              </label>
            </div>

            <div className="option-item">
              <label className="checkbox-label">
                <input
                  type="checkbox"
                  name="wpm_show_post_status"
                  checked={!!wpm_show_post_status}
                  onChange={(e) =>
                    updateOption("wpm_show_post_status", e.target.checked)
                  }
                />
                <span className="label-text">
                  {__("Show post status in admin bar", 'wp-museum')}
                </span>
              </label>
            </div>

            <div className="option-item">
              <label className="checkbox-label">
                <input
                  type="checkbox"
                  name="wpm_collection_override_taxonomy"
                  checked={!!wpm_collection_override_taxonomy}
                  onChange={(e) =>
                    updateOption(
                      "wpm_collection_override_taxonomy",
                      e.target.checked,
                    )
                  }
                />
                <span className="label-text">
                  {__(
                    "Redirect collection taxonomy archive pages to collection posts", 'wp-museum'
                  )}
                </span>
              </label>
            </div>
          </div>

          <div className="action-buttons">
            <Button variant="primary" onClick={doSave}>
              {__("Save Settings", "wp-museum")}
            </Button>
            <span role="status">{saveStatus}</span>
          </div>
        </>
      )}
    </div>
  );
};

export default GeneralOptions;
