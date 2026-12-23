import apiFetch from "@wordpress/api-fetch";
import { useState, useEffect } from "@wordpress/element";
import { Button, SVG, Path } from "@wordpress/components";

import type { RemoteClient, AdminOptions } from "../../../types";

// NOTE(wp-types): RemoteClient.blocked is `true | null` on the wire, never
// false, but the checkbox UI writes real booleans (including false) into local
// state before POSTing. This row type widens `blocked` to represent the local
// working shape without changing behavior.
interface RemoteClientRow extends Omit<RemoteClient, "blocked"> {
  blocked: boolean | null;
  delete?: boolean;
}

interface ClientsTableProps {
  clientData: RemoteClientRow[];
  updateBlocked: (index: number, isBlocked: boolean) => void;
  deleteItem: (index: number) => void;
}

const ClientsTable = (props: ClientsTableProps) => {
  const { clientData, updateBlocked, deleteItem } = props;

  const trash = (
    <SVG xmlns="http://www.w3.org/2000/svg" viewBox="-2 -2 24 24">
      <Path d="M12 4h3c.6 0 1 .4 1 1v1H3V5c0-.6.5-1 1-1h3c.2-1.1 1.3-2 2.5-2s2.3.9 2.5 2zM8 4h3c-.2-.6-.9-1-1.5-1S8.2 3.4 8 4zM4 7h11l-.9 10.1c0 .5-.5.9-1 .9H5.9c-.5 0-.9-.4-1-.9L4 7z" />
    </SVG>
  );

  const clientRows = clientData
    .filter((clientItem) => !clientItem.delete)
    .map((clientItem, index) => (
      <tr key={index}>
        <td>
          <Button icon={trash} onClick={() => deleteItem(index)} />
        </td>
        <td>
          <input
            type="checkbox"
            checked={!!clientItem.blocked}
            onChange={(event) => updateBlocked(index, event.target.checked)}
          />
        </td>
        <td>{clientItem.title}</td>
        <td>
          <a href={clientItem.url as string}>{clientItem.url}</a>
        </td>
        <td>{clientItem.registration_time}</td>
      </tr>
    ));

  return (
    <table className="widefat">
      <thead>
        <tr>
          <th></th>
          <th>Block</th>
          <th>Title</th>
          <th>URL</th>
          <th>First Registered</th>
        </tr>
      </thead>
      <tbody>
        {!!clientRows && clientRows.length > 0 ? (
          clientRows
        ) : (
          <tr>
            <td colSpan={5}>No registered clients</td>
          </tr>
        )}
      </tbody>
    </table>
  );
};

interface RemoteOptionsProps {
  siteOptions: Partial<AdminOptions>;
  updateSiteOption: <K extends keyof AdminOptions>(
    option: K,
    newValue: AdminOptions[K],
  ) => void;
}

const RemoteOptions = (props: RemoteOptionsProps) => {
  const { siteOptions, updateSiteOption } = props;

  const {
    wpm_allow_remote_requests,
    wpm_rest_authorized_domains,
  } = siteOptions;

  return (
    <div className="options-list">
      <div className="option-item">
        <label>
          <input
            type="checkbox"
            checked={!!wpm_allow_remote_requests}
            onChange={(event) =>
              updateSiteOption("wpm_allow_remote_requests", event.target.checked)
            }
          />
          Allow requests from other websites
        </label>
      </div>
      <div className="option-item">
        <label htmlFor="authorized-domains">
          Only from these domains, separated by commas (leave blank for all):
        </label>
        <input
          id="authorized-domains"
          type="text"
          value={wpm_rest_authorized_domains || ""}
          onChange={(event) =>
            updateSiteOption("wpm_rest_authorized_domains", event.target.value)
          }
        />
      </div>
    </div>
  );
};

interface RemoteAdminProps {}

const RemoteAdmin = (props: RemoteAdminProps) => {
  const [clientData, updateClientData] = useState<RemoteClientRow[]>([]);
  const [siteOptions, updateSiteOptions] = useState<Partial<AdminOptions>>({});

  const baseRestPath = "/wp-museum/v1";

  useEffect(() => {
    refreshClientData();
    refreshSiteOptions();
  }, []);

  const refreshClientData = () => {
    apiFetch<RemoteClient[]>({ path: `${baseRestPath}/remote_clients` }).then(
      (response) => {
        updateClientData(response);
        return response;
      },
    );
  };

  const refreshSiteOptions = () => {
    apiFetch<AdminOptions>({ path: `${baseRestPath}/admin_options` }).then(
      (response) => {
        updateSiteOptions(response);
        return response;
      },
    );
  };

  const doSave = () => {
    apiFetch({
      path: `${baseRestPath}/remote_clients`,
      method: "POST",
      data: clientData,
    });
    apiFetch({
      path: `${baseRestPath}/admin_options`,
      method: "POST",
      data: siteOptions,
    });
  };

  const updateSiteOption = <K extends keyof AdminOptions>(
    option: K,
    newValue: AdminOptions[K],
  ) => {
    const newOptions = Object.assign({}, siteOptions);
    newOptions[option] = newValue;
    updateSiteOptions(newOptions);
  };

  const updateBlocked = (index: number, isBlocked: boolean) => {
    const newClientData = [...clientData];
    newClientData[index].blocked = isBlocked;
    updateClientData(newClientData);
  };

  const deleteItem = (index: number) => {
    const newClientData = [...clientData];
    newClientData[index].delete = true;
    updateClientData(newClientData);
  };

  return (
    <div className="museum-admin-remote">
      <div className="admin-header">
        <h1>Remote Access</h1>
        <p>
          Choose whether pages on other websites may read your published museum
          data through the REST API, and from which domains. Published objects
          and collections are public whatever you choose here: these settings
          only control requests made by a visitor's browser from another site.
        </p>
      </div>

      <div className="section-header">
        <h2>Registered Clients</h2>
      </div>
      {clientData && (
        <ClientsTable
          clientData={clientData}
          updateBlocked={updateBlocked}
          deleteItem={deleteItem}
        />
      )}

      <div className="section-header">
        <h2>Options</h2>
      </div>
      {siteOptions && (
        <RemoteOptions
          siteOptions={siteOptions}
          updateSiteOption={updateSiteOption}
        />
      )}

      <div className="action-buttons">
        <Button variant="primary" onClick={doSave}>
          Save Settings
        </Button>
      </div>
    </div>
  );
};

export default RemoteAdmin;
